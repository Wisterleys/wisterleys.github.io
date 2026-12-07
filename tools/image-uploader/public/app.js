(function () {
  "use strict";

  const config = window.UPLOADER_CONFIG || { csrfToken: "", presets: {}, maxBytes: 10485760 };
  const presetSelect = document.getElementById("preset-select");
  const presetDetails = document.getElementById("preset-details");
  const imageInput = document.getElementById("image-input");
  const stage = document.getElementById("cropper-stage");
  const previewCanvas = document.getElementById("preview-canvas");
  const previewMeta = document.getElementById("preview-meta");
  const statusBox = document.getElementById("status-box");
  const confirmBox = document.getElementById("confirm-actions");
  const confirmMessage = document.getElementById("confirm-message");
  const btnConfirmAction = document.getElementById("btn-confirm-action");
  const btnCancelAction = document.getElementById("btn-cancel-action");
  const btnProcess = document.getElementById("btn-process");
  const btnZoomIn = document.getElementById("btn-zoom-in");
  const btnZoomOut = document.getElementById("btn-zoom-out");
  const btnRotateLeft = document.getElementById("btn-rotate-left");
  const btnRotateRight = document.getElementById("btn-rotate-right");
  const btnReset = document.getElementById("btn-reset");

  let selectedFile = null;
  let originalImage = null;
  let rotatedWidth = 0;
  let rotatedHeight = 0;
  let rotationDeg = 0;
  let cropperInstance = null;
  let pendingFlags = { overwrite: false, upscale: false };

  const getActivePreset = () => config.presets[presetSelect.value];

  const setStatus = (type, message) => {
    statusBox.hidden = false;
    statusBox.className = `status-box ${type === "success" ? "is-success" : "is-error"}`;
    statusBox.textContent = message;
  };

  const clearStatus = () => {
    statusBox.hidden = true;
    statusBox.textContent = "";
    confirmBox.hidden = true;
    pendingFlags = { overwrite: false, upscale: false };
  };

  const setControlsEnabled = (enabled) => {
    [btnZoomIn, btnZoomOut, btnRotateLeft, btnRotateRight, btnReset, btnProcess].forEach((b) => {
      b.disabled = !enabled;
    });
  };

  const renderPresetDetails = () => {
    const p = getActivePreset();
    if (!p) return;
    const existsBadge = p.exists ? " · <strong>Arquivo já existe no destino</strong>" : "";
    presetDetails.innerHTML =
      `<strong>Destino:</strong> <code>${p.repo_path}</code> &nbsp;|&nbsp; ` +
      `<strong>Saída:</strong> ${p.width}&times;${p.height} px (${p.aspect_label}, ${p.format.toUpperCase()})` +
      `${existsBadge}<br>${p.description}`;

    previewCanvas.width = p.width;
    previewCanvas.height = p.height;
    if (originalImage) {
      mountCropper();
    }
  };

  const buildRotatedDataUrl = (img, deg) => {
    const swap = deg === 90 || deg === 270;
    const w = swap ? img.naturalHeight : img.naturalWidth;
    const h = swap ? img.naturalWidth : img.naturalHeight;
    rotatedWidth = w;
    rotatedHeight = h;

    const canvas = document.createElement("canvas");
    canvas.width = w;
    canvas.height = h;
    const ctx = canvas.getContext("2d");
    ctx.translate(w / 2, h / 2);
    ctx.rotate((deg * Math.PI) / 180);
    ctx.drawImage(img, -img.naturalWidth / 2, -img.naturalHeight / 2);
    return canvas.toDataURL("image/png");
  };

  const computeNaturalCrop = () => {
    if (!cropperInstance) return null;
    const cropperImage = cropperInstance.getCropperImage();
    const cropperSelection = cropperInstance.getCropperSelection();
    if (!cropperImage || !cropperSelection) return null;

    const imgRect = cropperImage.getBoundingClientRect();
    const selRect = cropperSelection.getBoundingClientRect();
    if (imgRect.width <= 0 || imgRect.height <= 0 || selRect.width <= 0 || selRect.height <= 0) {
      return null;
    }

    const scaleX = rotatedWidth / imgRect.width;
    const scaleY = rotatedHeight / imgRect.height;

    return {
      x: Math.round((selRect.left - imgRect.left) * scaleX),
      y: Math.round((selRect.top - imgRect.top) * scaleY),
      width: Math.round(selRect.width * scaleX),
      height: Math.round(selRect.height * scaleY),
    };
  };

  const updatePreview = async () => {
    if (!cropperInstance) return;
    const p = getActivePreset();
    const selection = cropperInstance.getCropperSelection();
    if (!selection) return;

    try {
      const rendered = await selection.$toCanvas({ width: p.width, height: p.height });
      const ctx = previewCanvas.getContext("2d");
      previewCanvas.width = p.width;
      previewCanvas.height = p.height;
      ctx.clearRect(0, 0, p.width, p.height);
      ctx.drawImage(rendered, 0, 0, p.width, p.height);

      const crop = computeNaturalCrop();
      if (crop) {
        previewMeta.textContent =
          `Recorte na imagem original: ${crop.width}×${crop.height} px → Saída final: ${p.width}×${p.height} px (${p.format.toUpperCase()}).`;
      }
    } catch (_err) {
      // Ignorar erro transitório durante inicialização do canvas
    }
  };

  const mountCropper = () => {
    const p = getActivePreset();
    if (!originalImage || !p) return;

    if (cropperInstance) {
      cropperInstance.destroy();
      cropperInstance = null;
    }

    stage.innerHTML = "";
    const imgEl = document.createElement("img");
    imgEl.alt = "Imagem para recorte";
    imgEl.src = buildRotatedDataUrl(originalImage, rotationDeg);
    stage.appendChild(imgEl);

    const template = `
      <cropper-canvas background>
        <cropper-image translatable scalable></cropper-image>
        <cropper-shade hidden></cropper-shade>
        <cropper-handle action="move" plain></cropper-handle>
        <cropper-selection initial-coverage="0.8" aspect-ratio="${p.aspect_ratio}" movable resizable outlined>
          <cropper-grid role="grid" bordered covered></cropper-grid>
          <cropper-crosshair centered></cropper-crosshair>
          <cropper-handle action="move" theme-color="rgba(255, 255, 255, 0.25)"></cropper-handle>
          <cropper-handle action="n-resize"></cropper-handle>
          <cropper-handle action="e-resize"></cropper-handle>
          <cropper-handle action="s-resize"></cropper-handle>
          <cropper-handle action="w-resize"></cropper-handle>
          <cropper-handle action="ne-resize"></cropper-handle>
          <cropper-handle action="nw-resize"></cropper-handle>
          <cropper-handle action="se-resize"></cropper-handle>
          <cropper-handle action="sw-resize"></cropper-handle>
        </cropper-selection>
      </cropper-canvas>
    `;

    cropperInstance = new window.Cropper.Cropper(imgEl, {
      container: stage,
      template,
    });

    const selection = cropperInstance.getCropperSelection();
    const cropperImage = cropperInstance.getCropperImage();
    if (selection) {
      selection.addEventListener("change", () => updatePreview());
    }
    if (cropperImage) {
      cropperImage.$ready(() => {
        cropperImage.$center("contain");
        setTimeout(() => updatePreview(), 60);
      });
    }

    setControlsEnabled(true);
  };

  imageInput.addEventListener("change", () => {
    clearStatus();
    const file = imageInput.files && imageInput.files[0];
    if (!file) return;

    if (file.size > config.maxBytes) {
      setStatus("error", "O arquivo selecionado ultrapassa o limite de 10 MB.");
      imageInput.value = "";
      return;
    }

    selectedFile = file;
    rotationDeg = 0;

    const reader = new FileReader();
    reader.onload = () => {
      const img = new Image();
      img.onload = () => {
        originalImage = img;
        mountCropper();
      };
      img.onerror = () => {
        setStatus("error", "Não foi possível carregar a imagem selecionada.");
      };
      img.src = String(reader.result);
    };
    reader.readAsDataURL(file);
  });

  presetSelect.addEventListener("change", () => {
    clearStatus();
    renderPresetDetails();
  });

  btnZoomIn.addEventListener("click", () => {
    const ci = cropperInstance && cropperInstance.getCropperImage();
    if (ci) {
      ci.$zoom(0.15);
      setTimeout(() => updatePreview(), 40);
    }
  });

  btnZoomOut.addEventListener("click", () => {
    const ci = cropperInstance && cropperInstance.getCropperImage();
    if (ci) {
      ci.$zoom(-0.15);
      setTimeout(() => updatePreview(), 40);
    }
  });

  btnRotateLeft.addEventListener("click", () => {
    rotationDeg = (rotationDeg + 270) % 360;
    mountCropper();
  });

  btnRotateRight.addEventListener("click", () => {
    rotationDeg = (rotationDeg + 90) % 360;
    mountCropper();
  });

  btnReset.addEventListener("click", () => {
    rotationDeg = 0;
    mountCropper();
  });

  const submitUpload = async (confirmOverwrite, allowUpscale) => {
    if (!selectedFile || !cropperInstance) return;
    const p = getActivePreset();
    const crop = computeNaturalCrop();
    if (!crop) {
      setStatus("error", "Não foi possível calcular a área de recorte.");
      return;
    }

    const formData = new FormData();
    formData.append("csrf_token", config.csrfToken);
    formData.append("preset_id", p.id);
    formData.append("rotation", String(rotationDeg));
    formData.append("crop_x", String(crop.x));
    formData.append("crop_y", String(crop.y));
    formData.append("crop_width", String(crop.width));
    formData.append("crop_height", String(crop.height));
    formData.append("confirm_overwrite", confirmOverwrite ? "1" : "0");
    formData.append("allow_upscale", allowUpscale ? "1" : "0");
    formData.append("image", selectedFile);

    btnProcess.disabled = true;
    confirmBox.hidden = true;

    try {
      const response = await fetch("/upload.php", {
        method: "POST",
        body: formData,
        credentials: "same-origin",
      });
      const data = await response.json();

      if (response.status === 409 && data.code === "OVERWRITE_REQUIRED") {
        pendingFlags = { overwrite: true, upscale: allowUpscale };
        confirmMessage.textContent = data.message;
        confirmBox.hidden = false;
        return;
      }

      if (response.status === 422 && data.code === "UPSCALE_REQUIRED") {
        pendingFlags = { overwrite: confirmOverwrite, upscale: true };
        confirmMessage.textContent = data.message;
        confirmBox.hidden = false;
        return;
      }

      if (!response.ok || !data.ok) {
        setStatus("error", data.message || "Erro ao processar a imagem.");
        return;
      }

      p.exists = true;
      renderPresetDetails();
      setStatus("success", data.message);
    } catch (_err) {
      setStatus("error", "Erro de comunicação com o servidor local.");
    } finally {
      btnProcess.disabled = false;
    }
  };

  btnProcess.addEventListener("click", () => {
    clearStatus();
    submitUpload(false, false);
  });

  btnConfirmAction.addEventListener("click", () => {
    submitUpload(pendingFlags.overwrite, pendingFlags.upscale);
  });

  btnCancelAction.addEventListener("click", () => {
    confirmBox.hidden = true;
    pendingFlags = { overwrite: false, upscale: false };
  });

  renderPresetDetails();
})();
