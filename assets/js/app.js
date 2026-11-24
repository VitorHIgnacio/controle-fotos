const requiredInputs = new WeakMap();

const sidebarToggle = document.querySelector(".sidebar-toggle");
const sidebarScrim = document.querySelector("[data-sidebar-close]");

function setSidebarOpen(open) {
  document.body.classList.toggle("sidebar-open", open);
  sidebarToggle?.setAttribute("aria-expanded", String(open));
  sidebarToggle?.setAttribute(
    "aria-label",
    open ? "Fechar menu" : "Abrir menu",
  );
}

sidebarToggle?.addEventListener("click", () => {
  setSidebarOpen(!document.body.classList.contains("sidebar-open"));
});
sidebarScrim?.addEventListener("click", () => setSidebarOpen(false));
document.querySelectorAll(".sidebar-link").forEach((link) => {
  link.addEventListener("click", () => setSidebarOpen(false));
});
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape") setSidebarOpen(false);
});

document.querySelectorAll("input[type=file][multiple]").forEach((input) => {
  const queue = [];
  requiredInputs.set(input, input.required);

  input.addEventListener("change", async () => {
    const newlySelected = Array.from(input.files);
    input.value = "";
    if (!newlySelected.length) return;

    const form = input.closest("form");
    const submit = form?.querySelector(
      "button[type=submit], button:not([type])",
    );
    input.disabled = true;
    if (submit) submit.disabled = true;

    try {
      for (const file of newlySelected) {
        if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) {
          alert(`Formato não aceito: ${file.name}. Use JPG, PNG ou WebP.`);
          continue;
        }

        const duplicate = queue.some(
          (item) =>
            item.originalName === file.name &&
            item.size === file.size &&
            item.lastModified === file.lastModified,
        );
        if (duplicate) continue;

        const compressed = await compressPhoto(file);
        queue.push({
          ...compressed,
          originalName: file.name,
          size: file.size,
          lastModified: file.lastModified,
        });
      }
      updateUploadQueue(input, queue);
    } catch (error) {
      console.error("Não foi possível preparar as fotos selecionadas.", error);
      updateUploadQueue(input, queue);
      alert(
        "Não foi possível preparar uma ou mais fotos. Tente selecioná-las novamente.",
      );
    } finally {
      input.disabled = false;
      if (submit) submit.disabled = false;
    }
  });
});

function updateUploadQueue(input, queue) {
  const transfer = new DataTransfer();
  queue.forEach((item) => transfer.items.add(item.file));
  input.files = transfer.files;
  input.required = requiredInputs.get(input) && queue.length === 0;

  const label = input.closest("label");
  if (!label) return;

  let preview = label.nextElementSibling;
  if (!preview?.matches(".upload-preview")) {
    preview = document.createElement("div");
    preview.className = "upload-preview";
    preview.setAttribute("aria-live", "polite");
    label.insertAdjacentElement("afterend", preview);
  }
  if (queue.length === 0) {
    preview.remove();
    return;
  }
  preview.replaceChildren();

  queue.forEach((item, index) => {
    const card = document.createElement("div");
    card.className = "upload-preview-item";

    const image = document.createElement("img");
    image.src = item.preview;
    image.alt = item.originalName;

    const filename = document.createElement("span");
    filename.className = "upload-preview-name";
    filename.textContent = item.originalName;

    const remove = document.createElement("button");
    remove.type = "button";
    remove.className = "upload-remove";
    remove.setAttribute("aria-label", `Remover ${item.originalName}`);
    remove.title = `Remover ${item.originalName}`;
    remove.innerHTML =
      '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3m3 0-.8 13H6.8L6 7m4 4v5m4-5v5" /></svg>';
    remove.addEventListener("click", () => {
      URL.revokeObjectURL(queue[index].preview);
      queue.splice(index, 1);
      updateUploadQueue(input, queue);
    });

    card.append(image, filename, remove);
    preview.append(card);
  });
}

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

photoLightbox
  .querySelector("button")
  .addEventListener("click", closePhotoLightbox);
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
