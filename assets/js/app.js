const requiredInputs = new WeakMap();

const savedLocations = document.querySelector("#saved-locations");
const locationInput = document.querySelector(
  'input[name="location"][aria-controls="location-suggestions"]',
);
const locationSuggestionList = document.querySelector("#location-suggestions");
if (savedLocations && locationInput && locationSuggestionList) {
  const normalizeLocation = (value) =>
    value
      .normalize("NFD")
      .replace(/[\u0300-\u036f]/g, "")
      .toLowerCase();
  const suggestionList = locationSuggestionList;
  const locationOptions = Array.from(
    savedLocations.querySelectorAll("option"),
    (option) => option.value,
  );
  let matches = [];
  let activeIndex = -1;
  let blurTimeout;

  function closeLocationSuggestions() {
    suggestionList.hidden = true;
    locationInput.setAttribute("aria-expanded", "false");
    locationInput.removeAttribute("aria-activedescendant");
    activeIndex = -1;
  }

  function selectLocation(value) {
    locationInput.value = value;
    closeLocationSuggestions();
  }

  function updateActiveOption() {
    const options = suggestionList.querySelectorAll("[role=option]");
    options.forEach((option, index) => {
      const active = index === activeIndex;
      option.setAttribute("aria-selected", String(active));
      if (active) {
        locationInput.setAttribute("aria-activedescendant", option.id);
      }
    });
    if (activeIndex >= 0) {
      options[activeIndex].scrollIntoView({ block: "nearest" });
    } else {
      locationInput.removeAttribute("aria-activedescendant");
    }
  }

  function renderLocationSuggestions() {
    const entered = locationInput.value.trim();
    const normalized = normalizeLocation(entered);
    matches = normalized
      ? locationOptions.filter((location) =>
          normalizeLocation(location).startsWith(normalized),
        )
      : [];
    suggestionList.replaceChildren();
    activeIndex = -1;

    if (!matches.length) {
      closeLocationSuggestions();
      return;
    }

    matches.forEach((location, index) => {
      const option = document.createElement("button");
      option.type = "button";
      option.className = "location-suggestion";
      option.id = `location-suggestion-${index}`;
      option.setAttribute("role", "option");
      option.setAttribute("aria-selected", "false");
      option.textContent = location;
      option.addEventListener("click", () => selectLocation(location));
      suggestionList.append(option);
    });

    suggestionList.hidden = false;
    locationInput.setAttribute("aria-expanded", "true");
  }

  locationInput.addEventListener("input", renderLocationSuggestions);
  locationInput.addEventListener("focus", () => {
    clearTimeout(blurTimeout);
  });
  locationInput.addEventListener("blur", () => {
    blurTimeout = setTimeout(closeLocationSuggestions, 140);
  });
  suggestionList.addEventListener("mousedown", (event) => {
    event.preventDefault();
  });
  locationInput.addEventListener("keydown", (event) => {
    if (event.defaultPrevented) return;

    if (event.key === "ArrowDown" && matches.length) {
      event.preventDefault();
      activeIndex = (activeIndex + 1) % matches.length;
      updateActiveOption();
      return;
    }

    if (event.key === "ArrowUp" && matches.length) {
      event.preventDefault();
      activeIndex = activeIndex <= 0 ? matches.length - 1 : activeIndex - 1;
      updateActiveOption();
      return;
    }

    if (event.key === "Escape" && !suggestionList.hidden) {
      closeLocationSuggestions();
      return;
    }

    if (event.key === "Enter" && activeIndex >= 0) {
      event.preventDefault();
      selectLocation(matches[activeIndex]);
      return;
    }

    if (event.key === "Tab") {
      const entered = locationInput.value.trim();
      const normalized = normalizeLocation(entered);
      const exactMatch = locationOptions.some(
        (location) => normalizeLocation(location) === normalized,
      );
      const selectedMatch =
        activeIndex >= 0
          ? matches[activeIndex]
          : !exactMatch && matches.length === 1
            ? matches[0]
            : null;

      if (selectedMatch) locationInput.value = selectedMatch;
      closeLocationSuggestions();
    }
  });
}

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

const notifications = document.querySelector(".notifications");
if (notifications) {
  const dot = notifications.querySelector(".notification-dot");
  const feedback = notifications.querySelector(".notification-feedback");
  const list = notifications.querySelector(".notification-list");
  let refreshing = false;

  async function refreshNotifications() {
    if (refreshing) return;
    refreshing = true;
    try {
      const response = await fetch("notifications.php");
      if (!response.ok) throw new Error();
      const items = await response.json();
      const unread = items.some((item) => item.unread);
      dot.hidden = !unread;
      feedback.hidden = items.length > 0;
      feedback.textContent = "Nenhuma notificação.";
      list.replaceChildren(
        ...items.map((item) => {
          const row = document.createElement("li");
          const link = document.createElement("a");
          const message = document.createElement("strong");
          const request = document.createElement("small");
          link.href = "request.php?id=" + item.requestId;
          message.textContent = item.message;
          request.textContent = item.location + " · " + item.title;
          link.append(message, request);
          row.append(link);
          return row;
        }),
      );

      if (notifications.open && unread) {
        const marked = await fetch("notifications.php", {
          method: "POST",
          body: new URLSearchParams({
            csrf: notifications.dataset.csrf,
            latest_id: items[0].id,
          }),
          keepalive: true,
        });
        if (marked.ok) dot.hidden = true;
      }
    } catch {
      if (!list.children.length) {
        feedback.hidden = false;
        feedback.textContent = "Não foi possível carregar as notificações.";
      }
    } finally {
      refreshing = false;
    }
  }

  notifications.addEventListener("toggle", () => {
    if (notifications.open) refreshNotifications();
  });
  document.addEventListener("click", (event) => {
    if (!notifications.contains(event.target)) notifications.open = false;
  });
  notifications.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && notifications.open) {
      notifications.open = false;
      notifications.querySelector("summary").focus();
    }
  });
  refreshNotifications();
  setInterval(() => {
    if (!document.hidden) refreshNotifications();
  }, 15000);
  document.addEventListener("visibilitychange", () => {
    if (!document.hidden) refreshNotifications();
  });
}

const pageLoader = document.querySelector("#page-loader");
if (pageLoader) {
  let delayedShow;
  let delayedHide;

  function showPageLoader() {
    clearTimeout(delayedShow);
    clearTimeout(delayedHide);
    pageLoader.hidden = false;
    pageLoader.setAttribute("aria-hidden", "false");
    document.body.classList.add("page-is-loading");
    requestAnimationFrame(() => pageLoader.classList.add("is-visible"));
  }

  function hidePageLoader() {
    clearTimeout(delayedShow);
    pageLoader.classList.remove("is-visible");
    pageLoader.setAttribute("aria-hidden", "true");
    document.body.classList.remove("page-is-loading");
    delayedHide = setTimeout(() => {
      pageLoader.hidden = true;
    }, 220);
  }

  function showLoaderForNavigation() {
    clearTimeout(delayedShow);
    delayedShow = setTimeout(showPageLoader, 120);
  }

  let firstVisit = true;
  try {
    firstVisit = sessionStorage.getItem("controle-fotos-opened") !== "true";
    if (firstVisit) sessionStorage.setItem("controle-fotos-opened", "true");
  } catch (error) {
    console.warn(
      "Não foi possível salvar o estado da tela de abertura.",
      error,
    );
  }

  if (firstVisit) {
    const startedAt = performance.now();
    showPageLoader();
    const finishInitialLoad = () => {
      setTimeout(
        hidePageLoader,
        Math.max(0, 850 - (performance.now() - startedAt)),
      );
    };

    if (document.readyState === "complete") {
      finishInitialLoad();
    } else {
      window.addEventListener("load", finishInitialLoad, { once: true });
    }
  }

  document.addEventListener("click", (event) => {
    if (
      event.defaultPrevented ||
      event.button !== 0 ||
      event.metaKey ||
      event.ctrlKey ||
      event.shiftKey ||
      event.altKey ||
      !(event.target instanceof Element)
    ) {
      return;
    }

    const link = event.target.closest("a[href]");
    if (!link || link.hasAttribute("download")) return;
    if (link.target && link.target !== "_self") return;

    const destination = new URL(link.href, location.href);
    if (
      destination.origin !== location.origin ||
      destination.href === location.href
    ) {
      return;
    }

    showLoaderForNavigation();
  });

  document.addEventListener("submit", (event) => {
    if (
      event.defaultPrevented ||
      !(event.target instanceof HTMLFormElement) ||
      event.target.method.toLowerCase() === "dialog" ||
      (event.target.target && event.target.target !== "_self")
    ) {
      return;
    }

    showLoaderForNavigation();
  });

  window.addEventListener("pageshow", (event) => {
    if (event.persisted) hidePageLoader();
  });
}
