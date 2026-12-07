<?php
declare(strict_types=1);

final class ImageProcessor
{
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function getEnabledPresets(): array
    {
        $result = [];
        foreach ($this->config['presets'] as $id => $preset) {
            if (!empty($preset['enabled'])) {
                $targetPath = $this->resolveTargetPath($preset);
                $preset['exists'] = is_file($targetPath);
                $result[$id] = $preset;
            }
        }
        return $result;
    }

    public function process(
        string $presetId,
        array $file,
        array $crop,
        int $rotation,
        bool $confirmOverwrite,
        bool $allowUpscale
    ): array {
        // 1. Validar preset na allowlist do servidor
        $presets = $this->config['presets'];
        if (!isset($presets[$presetId]) || empty($presets[$presetId]['enabled'])) {
            return $this->error(400, 'Preset inválido ou não habilitado.');
        }
        $preset = $presets[$presetId];

        // 2. Validar upload PHP
        if (!isset($file['error']) || is_array($file['error'])) {
            return $this->error(400, 'Parâmetro de arquivo inválido.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return $this->error(400, $this->uploadErrorMessage((int) $file['error']));
        }
        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return $this->error(400, 'Arquivo enviado não é um upload válido.');
        }

        // 3. Limite de tamanho (10 MB)
        $maxBytes = (int) $this->config['limits']['max_file_bytes'];
        $fileSize = (int) filesize($file['tmp_name']);
        if ($fileSize <= 0 || $fileSize > $maxBytes) {
            return $this->error(413, 'O arquivo excede o limite máximo permitido de 10 MB.');
        }

        // 4. Validar MIME real via Fileinfo (rejeita SVG, PHP, HTML, executáveis, etc.)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowedMimes = $this->config['limits']['allowed_mimes'];
        if (!is_string($mime) || !in_array($mime, $allowedMimes, true)) {
            return $this->error(415, 'Formato de arquivo não permitido. Utilize apenas JPEG, PNG ou WebP.');
        }

        // 5. Checar dimensões e teto de 25 MP antes da decodificação GD
        $imageInfo = @getimagesize($file['tmp_name']);
        if ($imageInfo === false || empty($imageInfo[0]) || empty($imageInfo[1])) {
            return $this->error(422, 'Não foi possível ler as dimensões da imagem. Arquivo possivelmente corrompido.');
        }
        $rawWidth = (int) $imageInfo[0];
        $rawHeight = (int) $imageInfo[1];
        $maxPixels = (int) $this->config['limits']['max_pixels'];
        if (($rawWidth * $rawHeight) > $maxPixels) {
            return $this->error(422, 'A imagem ultrapassa o limite máximo de 25 megapixels.');
        }

        // 6. Validar rotação (somente múltiplos de 90 graus)
        if (!in_array($rotation, [0, 90, 180, 270], true)) {
            return $this->error(400, 'Ângulo de rotação inválido. Utilize múltiplos de 90 graus.');
        }

        // 7. Decodificação real pelo GD
        $srcImage = $this->decodeWithGd($file['tmp_name'], $mime);
        if (!$srcImage instanceof GdImage) {
            return $this->error(422, 'Arquivo de imagem corrompido ou inválido para decodificação.');
        }

        try {
            // 8. Normalizar orientação EXIF para JPEG
            if ($mime === 'image/jpeg') {
                $srcImage = $this->applyExifOrientation($srcImage, $file['tmp_name']);
            }

            // 9. Aplicar rotação solicitada pelo usuário (horário)
            if ($rotation !== 0) {
                $srcImage = $this->rotateClockwise($srcImage, $rotation);
            }

            $srcW = imagesx($srcImage);
            $srcH = imagesy($srcImage);

            // 10. Validar coordenadas de recorte no backend
            foreach (['x', 'y', 'width', 'height'] as $key) {
                if (!isset($crop[$key]) || !is_numeric($crop[$key])) {
                    return $this->error(400, 'Coordenadas de recorte ausentes ou inválidas.');
                }
            }

            $cx = (int) round((float) $crop['x']);
            $cy = (int) round((float) $crop['y']);
            $cw = (int) round((float) $crop['width']);
            $ch = (int) round((float) $crop['height']);

            // Ajustar pequenas variações de arredondamento nas bordas (até 2 px)
            if ($cx < 0 && $cx >= -2) {
                $cx = 0;
            }
            if ($cy < 0 && $cy >= -2) {
                $cy = 0;
            }
            if ($cx + $cw > $srcW && $cx + $cw <= $srcW + 2) {
                $cw = $srcW - $cx;
            }
            if ($cy + $ch > $srcH && $cy + $ch <= $srcH + 2) {
                $ch = $srcH - $cy;
            }

            if ($cx < 0 || $cy < 0 || $cw < 1 || $ch < 1 || ($cx + $cw) > $srcW || ($cy + $ch) > $srcH) {
                return $this->error(422, 'Área de recorte fora dos limites da imagem original.');
            }

            // Validar proporção obrigatória do preset
            $expectedRatio = (float) $preset['aspect_ratio'];
            $actualRatio = $cw / $ch;
            if (abs($actualRatio - $expectedRatio) > 0.04) {
                return $this->error(422, sprintf(
                    'A proporção do recorte não corresponde ao preset (%s).',
                    $preset['aspect_label']
                ));
            }

            $dstW = (int) $preset['width'];
            $dstH = (int) $preset['height'];

            // 11. Proteção contra ampliação de baixa resolução sem autorização explícita
            if (($cw < $dstW || $ch < $dstH) && !$allowUpscale) {
                return [
                    'http_status' => 422,
                    'body' => [
                        'ok' => false,
                        'code' => 'UPSCALE_REQUIRED',
                        'message' => sprintf(
                            'A área recortada (%d×%d px) é menor que as dimensões finais do preset (%d×%d px). Selecione uma área maior ou confirme a ampliação.',
                            $cw,
                            $ch,
                            $dstW,
                            $dstH
                        ),
                    ],
                ];
            }

            // 12. Verificar sobrescrita (HTTP 409)
            $targetPath = $this->resolveTargetPath($preset);
            if (is_file($targetPath) && !$confirmOverwrite) {
                return [
                    'http_status' => 409,
                    'body' => [
                        'ok' => false,
                        'code' => 'OVERWRITE_REQUIRED',
                        'exists' => true,
                        'repo_path' => $preset['repo_path'],
                        'message' => sprintf(
                            'O arquivo "%s" já existe. Confirme se deseja substituí-lo.',
                            $preset['repo_path']
                        ),
                    ],
                ];
            }

            // 13. Reprocessamento GD (remove metadados EXIF e preserva transparência)
            $dstImage = imagecreatetruecolor($dstW, $dstH);
            if (!$dstImage instanceof GdImage) {
                return $this->error(500, 'Falha ao alocar imagem de destino.');
            }

            imagealphablending($dstImage, false);
            imagesavealpha($dstImage, true);
            $transparent = imagecolorallocatealpha($dstImage, 0, 0, 0, 127);
            imagefill($dstImage, 0, 0, $transparent);

            if (!imagecopyresampled($dstImage, $srcImage, 0, 0, $cx, $cy, $dstW, $dstH, $cw, $ch)) {
                return $this->error(500, 'Falha ao redimensionar a imagem.');
            }

            // 14. Gravação em arquivo temporário no mesmo diretório + substituição atômica
            $targetDir = dirname($targetPath);
            if (!is_dir($targetDir) || !is_writable($targetDir)) {
                return $this->error(500, 'Diretório de destino indisponível para gravação.');
            }

            $tmpFile = $targetDir . '/.tmp_' . bin2hex(random_bytes(8));
            $saved = $this->encodeImage($dstImage, $tmpFile, $preset['format'], (int) $preset['quality']);
            if (!$saved || !is_file($tmpFile)) {
                @unlink($tmpFile);
                return $this->error(500, 'Falha ao gravar arquivo temporário da imagem.');
            }

            @chmod($tmpFile, 0644);
            if (!@rename($tmpFile, $targetPath)) {
                @unlink($tmpFile);
                return $this->error(500, 'Falha na substituição atômica do arquivo de destino.');
            }

            $outBytes = (int) filesize($targetPath);
            return [
                'http_status' => 200,
                'body' => [
                    'ok' => true,
                    'preset_id' => $preset['id'],
                    'repo_path' => $preset['repo_path'],
                    'width' => $dstW,
                    'height' => $dstH,
                    'format' => strtoupper($preset['format']),
                    'bytes' => $outBytes,
                    'message' => sprintf(
                        'Imagem processada e salva com sucesso em %s (%d×%d px, %s).',
                        $preset['repo_path'],
                        $dstW,
                        $dstH,
                        $this->formatBytes($outBytes)
                    ),
                ],
            ];
        } catch (Throwable) {
            return $this->error(500, 'Erro interno ao processar a imagem.');
        }
    }

    private function resolveTargetPath(array $preset): string
    {
        $base = rtrim((string) $this->config['output_base_dir'], '/');
        return $base . '/' . ltrim((string) $preset['relative_output'], '/');
    }

    private function decodeWithGd(string $path, string $mime): GdImage|false
    {
        return match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            default => false,
        };
    }

    private function applyExifOrientation(GdImage $img, string $path): GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($path);
        $orientation = isset($exif['Orientation']) ? (int) $exif['Orientation'] : 1;

        return match ($orientation) {
            3 => $this->rotateClockwise($img, 180),
            6 => $this->rotateClockwise($img, 90),
            8 => $this->rotateClockwise($img, 270),
            default => $img,
        };
    }

    private function rotateClockwise(GdImage $img, int $degrees): GdImage
    {
        // imagerotate usa ângulo anti-horário
        $ccw = (360 - ($degrees % 360)) % 360;
        if ($ccw === 0) {
            return $img;
        }
        $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
        $rotated = imagerotate($img, $ccw, $transparent);
        if ($rotated instanceof GdImage) {
            imagesavealpha($rotated, true);
            return $rotated;
        }
        return $img;
    }

    private function encodeImage(GdImage $img, string $path, string $format, int $quality): bool
    {
        return match ($format) {
            'webp' => @imagewebp($img, $path, $quality),
            'png' => @imagepng($img, $path, $quality),
            default => false,
        };
    }

    private function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'O arquivo excede o tamanho máximo permitido.',
            UPLOAD_ERR_PARTIAL => 'O upload do arquivo foi interrompido.',
            UPLOAD_ERR_NO_FILE => 'Nenhum arquivo foi enviado.',
            default => 'Erro ao receber o arquivo enviado.',
        };
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return number_format($bytes / (1024 * 1024), 2, ',', '.') . ' MB';
        }
        return number_format($bytes / 1024, 1, ',', '.') . ' KB';
    }

    private function error(int $status, string $message): array
    {
        return [
            'http_status' => $status,
            'body' => [
                'ok' => false,
                'message' => $message,
            ],
        ];
    }
}
