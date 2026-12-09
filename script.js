const products = (window.TUKUO_PRODUCTS || []).map(product => ({ ...product, id: Number(product.id), price: Number(product.price), stock: Number(product.stock) }));

const productGrid = document.querySelector("#product-grid");
const searchInput = document.querySelector("#search-input");
const emptyState = document.querySelector("#empty-state");
const filterButtons = document.querySelectorAll(".filter-button");
const cartPanel = document.querySelector("#cart-panel");
const cartBackdrop = document.querySelector("#drawer-backdrop");
const cartItemsElement = document.querySelector("#cart-items");
const cartCountElement = document.querySelector("#cart-count");
const cartSubtotalElement = document.querySelector("#cart-subtotal");
const toast = document.querySelector("#toast");
const productDialog = document.querySelector("#product-dialog");
let activeDetailProduct = null;

let activeCategory = "Semua";
let cart = [];
try {
  const savedCart = JSON.parse(localStorage.getItem("tukuo_cart") || "[]");
  if (Array.isArray(savedCart)) cart = savedCart.filter(item =>
    products.some(product => product.id === Number(item.id)) &&
    Number(item.quantity) > 0
  ).map(item => {
    const product = products.find(product => product.id === Number(item.id));
    return { ...product, quantity: Math.min(99, Number(item.quantity)) };
  });
} catch (_) { cart = []; }
let toastTimer;

function escapeHTML(value) {
  return String(value).replace(/[&<>"\']/g, char => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"' : "&quot;", "'" : "&#39;" }[char]));
}

function getProductImages(product) {
  const images = [];
  if (product.image) images.push(product.image);

  let extra = [];
  if (Array.isArray(product.gallery)) {
    extra = product.gallery;
  } else if (typeof product.gallery === "string" && product.gallery.trim() !== "") {
    try {
      const parsed = JSON.parse(product.gallery);
      extra = Array.isArray(parsed) ? parsed : [];
    } catch (_) {
      extra = product.gallery.split(/[\r\n,]+/);
    }
  }

  extra.forEach((source) => {
    if (typeof source === "string" && source.trim() !== "") images.push(source.trim());
  });

  return [...new Set(images)];
}

function galleryMarkup(images, productName, imageClass) {
  const label = `Foto ${productName}`;
  const slides = images.map((source, index) => `
    <img class="${imageClass} gallery-slide" src="${escapeHTML(source)}" alt="${escapeHTML(productName)} foto ${index + 1}" loading="lazy" draggable="false">
  `).join("");

  if (images.length <= 1) {
    return `<div class="gallery-track" tabindex="0" role="group" aria-label="${escapeHTML(label)}">${slides}</div>`;
  }

  return `
    <div class="gallery-track" tabindex="0" role="group" aria-label="${escapeHTML(label)}">${slides}</div>
    <button class="gallery-arrow gallery-prev" type="button" data-gallery-prev aria-label="Foto sebelumnya">‹</button>
    <button class="gallery-arrow gallery-next" type="button" data-gallery-next aria-label="Foto berikutnya">›</button>
    <div class="gallery-dots" aria-hidden="true">${images.map((_, index) => `<span class="gallery-dot${index === 0 ? " is-active" : ""}"></span>`).join("")}</div>
  `;
}

function gallerySlides(gallery) {
  return Array.from(gallery.querySelectorAll(".gallery-slide"));
}

function galleryIndex(gallery) {
  const track = gallery.querySelector(".gallery-track");
  const slides = gallerySlides(gallery);
  if (!track || slides.length === 0) return 0;

  const center = track.scrollLeft + track.clientWidth / 2;
  let closest = 0;
  let bestDistance = Infinity;
  slides.forEach((slide, index) => {
    const slideCenter = slide.offsetLeft + slide.offsetWidth / 2;
    const distance = Math.abs(slideCenter - center);
    if (distance < bestDistance) {
      bestDistance = distance;
      closest = index;
    }
  });
  return closest;
}

function refreshGallery(gallery) {
  if (!gallery) return;
  const index = galleryIndex(gallery);
  const dots = gallery.querySelectorAll(".gallery-dot");
  dots.forEach((dot, dotIndex) => dot.classList.toggle("is-active", dotIndex === index));

  const prev = gallery.querySelector("[data-gallery-prev]");
  const next = gallery.querySelector("[data-gallery-next]");
  if (prev) prev.disabled = index <= 0;
  if (next) next.disabled = index >= gallerySlides(gallery).length - 1;
}

function scrollGalleryTo(gallery, index) {
  const track = gallery.querySelector(".gallery-track");
  const slides = gallerySlides(gallery);
  if (!track || slides.length === 0) return;
  const target = slides[Math.max(0, Math.min(slides.length - 1, index))];
  track.scrollTo({ left: target.offsetLeft, behavior: "smooth" });
}

function moveGallery(gallery, direction) {
  scrollGalleryTo(gallery, galleryIndex(gallery) + direction);
}

function formatPrice(price) {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0
  }).format(price);
}

function renderProducts() {
  const keyword = searchInput.value.trim().toLowerCase();
  const visibleProducts = products.filter((product) => {
    const matchesCategory = activeCategory === "Semua" || product.category === activeCategory;
    const matchesSearch = product.name.toLowerCase().includes(keyword);
    return matchesCategory && matchesSearch;
  });

  productGrid.innerHTML = visibleProducts.map((product) => {
    const images = getProductImages(product);
    return `
    <article class="product-card">
      <div class="product-image-wrap" data-gallery>
        ${galleryMarkup(images, product.name, "product-image")}
        <span class="condition-tag">${product.stock > 0 ? "PRE-LOVED" : "HABIS"}</span>
      </div>
      <div class="product-details">
        <div class="product-meta"><span>${escapeHTML(product.category)}</span><span>Size ${escapeHTML(product.size)}</span></div>
        <h3><button class="product-title" type="button" data-detail="${product.id}">${escapeHTML(product.name)}</button></h3>
        <div class="product-bottom">
          <span class="price">${formatPrice(product.price)}</span>
          <button class="add-button" type="button" data-add="${product.id}">+ Tambah</button>
        </div>
      </div>
    </article>
  `;
  }).join("");

  productGrid.querySelectorAll("[data-gallery]").forEach(refreshGallery);
  emptyState.hidden = visibleProducts.length > 0;
}

function openProductDetail(productId) {
  const product = products.find((item) => item.id === productId);
  if (!product) return;

  activeDetailProduct = product;
  const detailGallery = document.querySelector("#detail-gallery");
  detailGallery.innerHTML = galleryMarkup(getProductImages(product), product.name, "detail-image");
  refreshGallery(detailGallery);
  document.querySelector("#detail-category").textContent = product.category;
  document.querySelector("#detail-name").textContent = product.name;
  document.querySelector("#detail-price").textContent = formatPrice(product.price);
  document.querySelector("#detail-description").textContent = product.description;
  document.querySelector("#detail-size").textContent = product.size;
  document.querySelector("#detail-condition").textContent = product.condition;
  document.querySelector("#detail-type").textContent = product.category;
  productDialog.showModal();
}

function showToast(message) {
  toast.textContent = message;
  toast.classList.add("is-visible");
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toast.classList.remove("is-visible"), 2200);
}

function addToCart(productId) {
  const selectedProduct = products.find((product) => product.id === productId);
  const existingItem = cart.find((item) => item.id === productId);

  if (existingItem) {
    existingItem.quantity += 1;
  } else {
    cart.push({ ...selectedProduct, quantity: 1 });
  }

  renderCart();
  showToast(`${selectedProduct.name} ditambahkan ke keranjang`);
}

function updateQuantity(productId, change) {
  const item = cart.find((cartItem) => cartItem.id === productId);
  if (!item) return;

  item.quantity += change;
  cart = cart.filter((cartItem) => cartItem.quantity > 0);
  renderCart();
}

function renderCart() {
  localStorage.setItem("tukuo_cart", JSON.stringify(cart));
  const totalItems = cart.reduce((total, item) => total + item.quantity, 0);
  const subtotal = cart.reduce((total, item) => total + item.price * item.quantity, 0);

  cartCountElement.textContent = totalItems;
  cartSubtotalElement.textContent = formatPrice(subtotal);

  if (cart.length === 0) {
    cartItemsElement.innerHTML = '<p class="cart-empty">Keranjangmu masih kosong.</p>';
    return;
  }

  cartItemsElement.innerHTML = cart.map((item) => `
    <article class="cart-item">
      <img src="${escapeHTML(item.image)}" alt="${escapeHTML(item.name)}" loading="lazy">
      <div>
        <h3>${escapeHTML(item.name)}</h3>
        <p>${formatPrice(item.price)}</p>
        <div class="quantity-control" aria-label="Jumlah ${item.name}">
          <button type="button" data-quantity="-1" data-id="${item.id}" aria-label="Kurangi ${item.name}">−</button>
          <span>${item.quantity}</span>
          <button type="button" data-quantity="1" data-id="${item.id}" aria-label="Tambah ${item.name}">+</button>
        </div>
      </div>
      <button class="remove-item" type="button" data-remove="${item.id}" aria-label="Hapus ${item.name}">×</button>
    </article>
  `).join("");
}

function setCartOpen(isOpen) {
  cartPanel.classList.toggle("is-open", isOpen);
  cartPanel.setAttribute("aria-hidden", String(!isOpen));
  cartPanel.inert = !isOpen;
  cartBackdrop.hidden = !isOpen;
  document.querySelector("#cart-toggle").setAttribute("aria-expanded", String(isOpen));
  document.body.style.overflow = isOpen ? "hidden" : "";
  if (isOpen) document.querySelector("#cart-close").focus();
  syncFloatingNav();
}

filterButtons.forEach((button) => {
  button.addEventListener("click", () => {
    activeCategory = button.dataset.category;
    filterButtons.forEach((item) => item.classList.toggle("is-active", item === button));
    renderProducts();
  });
});

searchInput.addEventListener("input", renderProducts);

productGrid.addEventListener("click", (event) => {
  const detailButton = event.target.closest("[data-detail]");
  const addButton = event.target.closest("[data-add]");
  if (detailButton) openProductDetail(Number(detailButton.dataset.detail));
  if (addButton) addToCart(Number(addButton.dataset.add));
});

document.addEventListener("click", (event) => {
  if (!(event.target instanceof Element)) return;
  const arrow = event.target.closest("[data-gallery-prev], [data-gallery-next]");
  if (!arrow) return;
  const gallery = arrow.closest("[data-gallery]");
  if (!gallery) return;
  event.preventDefault();
  moveGallery(gallery, arrow.hasAttribute("data-gallery-next") ? 1 : -1);
});

let galleryScrollFrame;
document.addEventListener("scroll", (event) => {
  const track = event.target;
  if (!(track instanceof Element) || !track.classList.contains("gallery-track")) return;
  const gallery = track.closest("[data-gallery]");
  if (!gallery) return;
  window.cancelAnimationFrame(galleryScrollFrame);
  galleryScrollFrame = window.requestAnimationFrame(() => refreshGallery(gallery));
}, true);

document.addEventListener("keydown", (event) => {
  if (event.key !== "ArrowLeft" && event.key !== "ArrowRight") return;
  if (!(event.target instanceof Element)) return;
  const gallery = event.target.closest("[data-gallery]");
  if (!gallery) return;
  event.preventDefault();
  moveGallery(gallery, event.key === "ArrowRight" ? 1 : -1);
});

cartItemsElement.addEventListener("click", (event) => {
  const quantityButton = event.target.closest("[data-quantity]");
  const removeButton = event.target.closest("[data-remove]");

  if (quantityButton) {
    updateQuantity(Number(quantityButton.dataset.id), Number(quantityButton.dataset.quantity));
  }

  if (removeButton) {
    cart = cart.filter((item) => item.id !== Number(removeButton.dataset.remove));
    renderCart();
  }
});

document.querySelector("#detail-close").addEventListener("click", () => productDialog.close());
productDialog.addEventListener("click", (event) => {
  if (event.target === productDialog) productDialog.close();
});
document.querySelector("#detail-add").addEventListener("click", () => {
  if (!activeDetailProduct) return;
  addToCart(activeDetailProduct.id);
  productDialog.close();
});

document.querySelector("#cart-toggle").addEventListener("click", () => setCartOpen(true));
document.querySelector("#cart-close").addEventListener("click", () => setCartOpen(false));
cartBackdrop.addEventListener("click", () => setCartOpen(false));
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape" && cartPanel.classList.contains("is-open")) setCartOpen(false);
});

document.querySelector("#checkout-button").addEventListener("click", () => {
  const isLoggedIn = document.body.dataset.loggedIn === "1";
  if (!isLoggedIn) {
    window.location.href = "login.php";
    return;
  }
  if (cart.length === 0) {
    showToast("Tambahkan produk terlebih dahulu.");
    return;
  }
  localStorage.setItem("tukuo_cart", JSON.stringify(cart));
  window.location.href = "checkout.php";
});

renderProducts();
renderCart();


// About popup
const aboutDialog = document.getElementById("about-dialog");
const aboutOpen = document.getElementById("about-open");
const aboutClose = document.getElementById("about-close");

if (aboutOpen && aboutDialog) {
  aboutOpen.addEventListener("click", (event) => {
    event.preventDefault();
    event.stopPropagation();
    if (!aboutDialog.open) aboutDialog.showModal();
  });
}

if (aboutClose && aboutDialog) {
  aboutClose.addEventListener("click", () => aboutDialog.close());
  aboutDialog.addEventListener("click", (event) => {
    if (event.target === aboutDialog) aboutDialog.close();
  });
}


// Testimoni popup
const testimoniDialog = document.getElementById("testimoni-dialog");
const testimoniOpen = document.getElementById("testimoni-open");
const testimoniClose = document.getElementById("testimoni-close");

if (testimoniOpen && testimoniDialog) {
  testimoniOpen.addEventListener("click", (event) => {
    event.preventDefault();
    event.stopPropagation();
    if (!testimoniDialog.open) testimoniDialog.showModal();
  });
}

if (testimoniClose && testimoniDialog) {
  testimoniClose.addEventListener("click", () => testimoniDialog.close());
  testimoniDialog.addEventListener("click", (event) => {
    if (event.target === testimoniDialog) testimoniDialog.close();
  });
}


// Collapse the floating navbar into a circular TUKUO badge while scrolling down
// or whenever the cart drawer is open.
const floatingNav = document.querySelector(".site-header.floating-nav");
let navTicking = false;

function syncFloatingNav() {
  if (!floatingNav) return;
  const cartOpen = cartPanel.classList.contains("is-open");
  floatingNav.classList.toggle("is-collapsed", window.scrollY > 120 || cartOpen);
  navTicking = false;
}

if (floatingNav) {
  window.addEventListener("scroll", () => {
    if (navTicking) return;
    navTicking = true;
    window.requestAnimationFrame(syncFloatingNav);
  }, { passive: true });

  syncFloatingNav();
}


// Closing a dialog restores focus to its nav trigger, and :focus-within would
// then keep the floating navbar expanded. Release that focus so the pill can
// collapse again while scrolling.
[aboutDialog, testimoniDialog].forEach((dialog) => {
  if (!dialog) return;
  dialog.addEventListener("close", () => {
    window.setTimeout(() => {
      const active = document.activeElement;
      if (active && active.closest && active.closest(".site-header.floating-nav")) {
        active.blur();
      }
    }, 50);
  });
});
