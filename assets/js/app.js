document.querySelectorAll("input[type=file][multiple]").forEach((input) => {
  input.addEventListener("change", async () => {
    if (input.files.length > 20) {
      alert("Selecione até 20 fotos por envio.");
      input.value = "";
      return;
    }

    input.closest("label")?.querySelector(".upload-preview")?.remove();
    const preview = document.createElement("div");
    preview.className = "upload-preview";
    input.closest("label")?.append(preview);

    const form = input.closest("form");
    const submit = form?.querySelector('button[type=submit], button:not([type])');
    if (submit) submit.disabled = true;

    const compressed = [];
    for (const file of Array.from(input.files)) {
      if (!file.type.startsWith("image/")) continue;
      const item = await compressPhoto(file);
      compressed.push(item.file);
      const img = document.createElement("img");
      img.src = item.preview;
      img.alt = file.name;
      preview.append(img);
    }

    if (compressed.length) {
      const transfer = new DataTransfer();
      compressed.forEach((file) => transfer.items.add(file));
      input.files = transfer.files;
    }
    if (submit) submit.disabled = false;
  });
});

async function compressPhoto(file) {
  const bitmap = await createImageBitmap(file).catch(() => null);
  if (!bitmap) return { file, preview: URL.createObjectURL(file) };

  const maxSize = 1600;
  const scale = Math.min(1, maxSize / Math.max(bitmap.width, bitmap.height));
  const width = Math.max(1, Math.round(bitmap.width * scale));
  const height = Math.max(1, Math.round(bitmap.height * scale));
  const canvas = document.createElement("canvas");
  canvas.width = width;
  canvas.height = height;
  canvas.getContext("2d").drawImage(bitmap, 0, 0, width, height);
  bitmap.close?.();

  const blob = await new Promise((resolve) =>
    canvas.toBlob(resolve, "image/webp", 0.75),
  );
  if (!blob) return { file, preview: URL.createObjectURL(file) };

  const baseName = file.name.replace(/\.[^.]+$/, "") || "foto";
  const compressed = new File([blob], baseName + ".webp", {
    type: "image/webp",
  });
  return { file: compressed, preview: URL.createObjectURL(blob) };
}

const photoLightbox = document.createElement("div");
photoLightbox.className = "photo-lightbox";
photoLightbox.innerHTML =
  '<button type="button" aria-label="Fechar preview">×</button><img alt="Preview da foto">';
document.body.append(photoLightbox);

function closePhotoLightbox() {
  photoLightbox.classList.remove("open");
}

photoLightbox.querySelector("button").addEventListener("click", closePhotoLightbox);
photoLightbox.addEventListener("click", (event) => {
  if (event.target === photoLightbox) closePhotoLightbox();
});
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape") closePhotoLightbox();
});

document.querySelectorAll(".photos a").forEach((link) => {
  link.removeAttribute("target");
  link.addEventListener("click", (event) => {
    event.preventDefault();
    const image = photoLightbox.querySelector("img");
    image.src = link.href;
    photoLightbox.classList.add("open");
  });
});
