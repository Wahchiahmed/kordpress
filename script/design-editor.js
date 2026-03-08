/**
 * ================================================
 * PROFESSIONAL DESIGN EDITOR - FABRIC.JS
 * ================================================
 * Éditeur de design professionnel pour PrintShop
 */

// ================================================
// VARIABLES GLOBALES
// ================================================
let canvas;
let currentView = "front"; // front | back
let zoomLevel = 1;
let gridEnabled = false;
let currentProductType = "tshirt";

// Stockage design pour chaque vue (front/back)
let designsByView = {
  front: null,
  back: null,
};

// ================================================
// CONFIGURATION DES PRODUITS AVEC MOCKUPS (FRONT/BACK)
// ================================================
const products = {
  tshirt: {
    width: 300,
    height: 350,
    label: "👕 T-Shirt",
    mockupFront:
      "https://i.etsystatic.com/53627910/r/il/fb3cbf/6187582920/il_570xN.6187582920_3v69.jpg",
    mockupBack:
      "https://cdn.mockupnest.com/wp-content/uploads/edd/2025/04/001-Floating-Oversized-T-Shirt-Mockup-From-Back-Side.jpg?class=large",
    canvasPosition: { top: "50%", left: "50%", width: 220, height: 280 },
  },

  hoodie: {
    width: 300,
    height: 350,
    label: "🧥 Sweat à Capuche",
    mockupFront:
      "https://yi-files.yellowimages.com/products/955000/955688/1754070-cover.jpg",
    mockupBack:
      "https://img.freepik.com/psd-gratuit/maquette-blanche-capuche-blanche-vue-arriere-parfaite-pour-presentation-conception_191095-83416.jpg?semt=ais_hybrid&w=740&q=80",
    canvasPosition: { top: "50%", left: "50%", width: 220, height: 280 },
  },

  mug: {
    width: 250,
    height: 250,
    label: "☕ Mug",
    mockupFront:
      "https://unblast.com/wp-content/uploads/2020/04/Photo-realistic-Mug-Mockup-2.jpg",
    mockupBack:
      "https://unblast.com/wp-content/uploads/2020/04/Photo-realistic-Mug-Mockup-2.jpg",
    canvasPosition: { top: "50%", left: "50%", width: 180, height: 120 },
  },

  bag: {
    width: 300,
    height: 350,
    label: "👜 Tote Bag",
    mockupFront:
      "https://unblast.com/wp-content/uploads/2019/02/tote-bag-mockup-2-1.jpg",
    mockupBack:
      "https://unblast.com/wp-content/uploads/2019/02/tote-bag-mockup-2-1.jpg",
    canvasPosition: { top: "50%", left: "50%", width: 220, height: 280 },
  },

  phone: {
    width: 200,
    height: 400,
    label: "📱 Coque Téléphone",
    mockupFront:
      "data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wCEAAkGBw0NDQ0NDQ0NDQ0NDQ0IBwcICA8IDQcNFxEWFhURExMkHSggGBoxJxMTIjIhJSkyOi86Fx8zPD8sNygtLisBCgoKDQ0NFQ0PFSsdFSUyLTgrLTctKysrKzcyLSsrKysrKys3KysrKysrKysrLSsrKzcuKysrKys3KysrKysrK//AABEIALcBEwMBIgACEQEDEQH/xAAbAAEBAAMBAQEAAAAAAAAAAAAAAQIDBgUEB//EAD8QAQABAgIFCAUKBQUAAAAAAAABAgMEEQUGEiExExQzQVFxcrEiI2JzkgclMkJhgZGh0dI1UlTB8BVEorLC/8QAFQEBAQAAAAAAAAAAAAAAAAAAAAH/xAAVEQEBAAAAAAAAAAAAAAAAAAAAAf/aAAwDAQACEQMRAD8A7UAAAAFAAAUUEUIAUUAVQTIyUBiZMkBjkMkBiKgIjJJBEUBEUBAAAAAAUAAABQAUgAVIUBRQFgUDIVQQUBEZICSjJAYyjJAYioCIyliBKKgILKAAAAAoACooAKAACgsAKkLAMlSGdqnaqpp6qqqaZ7pkGy1hq64zind1VVTFMT3NnMbns/G83XPWKNH4e5e2Zr2KreHw+Ft1xb5xerz2aNr6tMREzM5cI7XMaqa13cZi+aYyzVZuXKKr2Eu4XHX9ivLfNMxNW6cpzzB3PMrns/Gcyuez8bVTZmJ9Cu7TMfRrqvVX4nviZnd/mcPvw12a6ImqMqt9FymN8RVE5Tl9iSj5OZXPZ+MnBXOyn44egkqPIriaZyndPZLFs1jrijD1XuE2ppr2vZmqImPz/J52ExW3ESD7JSSKgElJWQESVQEAkElFAQAAAFABQAFRQFhFgBYRYAhlDGFgGTZh+kt+OjzhrbMP0lvx0ecA+DWnRFjHWMVaxFzkaKaqMTGNmuLcYOqmmJ2853RHe5vUXQmAtXruLs6Qo0lds26rdEWdmmMNTO/6Mdc5cXrfKZo/EX8Bcow9FVyeXs4rEYa3vqxVuid9MR179mrLr2XIfJ3o7E1aRpxMYe9h7Fqzcs4m5iLNeG5eZyyoiJ3zwzQeJVrVpKqrn/O73L7W3To7ankI37sPFrhl9Thn9ub93wle1RFWWW1EVbM/V9GNzjbWi8NOmZpjQ9MRFvnVOm4tzsVXcuMRls575jjnu7HaW+H2dUx17o3+ajNBAeFrxOWi8bPZamY/GHN6sYma7NEz2Q6TXaqI0ZjJqjOmLWddMb84zjOHHaoVepo7gdhRLZEtFqW2JBkACIqAhISCAAhISAACgAoQAKigAAoAKyhisAybcJGd2iPair8N/wDZqbcHPraO/wDtIPSriJziYzjsne18jR2f8qv1Z1cTMGMW6ezjxiapmJ+5nmmaZgpMpmgPF10ynRuLieE24iYnfE+lDjNUOgo7nY67U7WjMZTPCbWzMxxj0ocbqf0FHcDrrTdDRab4BkIAqACEiAIsoASAAAKACgAAAoAKIoDKGKwDKGyx0lvx0f8AaGuGeH6S346PMHp1cUzSqd6ZgyzGOZmCpmmaZg8PXmuY0XjZjjFrajvzhx+p/QUdzrde5+asd7mfOHJaodDT3A6+03Q0Wm6AZKgCoACAAgAASAACgAKigAAKgCgAqwgDKGzD9Jb8dPm1w2YfpLfjo8wehVO9jmtc72OYLmZsQFzQljmDw9e5+asd7mfOHJaodDT3Or17n5qx3uZ84clqf0NPcDsLTfDRa6m6AZKkKACAAAgABIAAAoAAAKIAoACoAqosAsNmH6S346fNrbMP0lvx0+cA+6vixzW5xYZgpmgC5oMZB4WvU/NWO9zPnDk9Tuhp7nV69fwrHe5nzhyep0+pp7gdja6m+Hz2eDfSDMRQAAEAAAAAARQFAAAAAAAFEAVYQBlDZh+kt+Onza4WivZqpq/lmKsvvB6FxgcpFW+mc48kBUzQBc0kAeBr3/Csd7mfOHJ6nT6qnue18pul7VjAXMPNUTexWVmzZifSijOJqqmOzd+bxdTo9TT3A7G1wh9FL57PBvpBnAQAAAAAAAAAioAoACoAogCiKAAAqAKSgD4cbar3zbrroq/mtVzRn+rncb/qcTPJ469EdUTFFWX5OuqpzfPXYieoHEV3dNR/v73wW/2sOX01/X3vgtftdpVho7GPNY7IBxnL6a/r7/wWv2k3dNTu5/f+6m3H/l2XNY7IOax2R+APzqnVa7evTdxF25drn6d29cm5VV9jt9E4CLNFNMRwjJ6FOGiG6ijIGVENtLGIZwCqkKAAAAAAAgAAAoAAAAAAAAAKIAogATAAxmljstiAw2U2WzIyBr2VyZ5GQJEKACgAAAAAioACAZqgDIAAAAAAAAAAAAAAAAAAAAAAAAAAAAAEABJAAAB//9k=",
    mockupBack:
      "https://images.unsplash.com/photo-1601784551446-20c9e07cdbdb?w=300&h=600&fit=crop",
    canvasPosition: { top: "50%", left: "50%", width: 160, height: 320 },
  },
};

// Templates prédéfinis
const templates = {
  minimal: {
    name: "Minimal",
    objects: [
      {
        type: "text",
        text: "MINIMAL",
        fontSize: 60,
        fontFamily: "Helvetica",
        fill: "#000000",
        top: 100,
        left: 150,
      },
    ],
  },
  vintage: {
    name: "Vintage",
    objects: [
      {
        type: "text",
        text: "VINTAGE",
        fontSize: 50,
        fontFamily: "Georgia",
        fill: "#8B4513",
        top: 100,
        left: 150,
      },
      {
        type: "circle",
        radius: 80,
        fill: "#F4A460",
        opacity: 0.3,
        top: 80,
        left: 150,
      },
    ],
  },
  modern: {
    name: "Moderne",
    objects: [
      {
        type: "rect",
        width: 250,
        height: 10,
        fill: "#667eea",
        top: 120,
        left: 25,
      },
      {
        type: "text",
        text: "MODERN",
        fontSize: 70,
        fontFamily: "Impact",
        fill: "#667eea",
        top: 150,
        left: 150,
      },
    ],
  },
};

// ================================================
// INITIALISATION
// ================================================
document.addEventListener("DOMContentLoaded", function () {
  initCanvas();
  initEventListeners();

  // Charge le produit par défaut
  loadProductMockup("tshirt");

  // Démarre en front
  switchView("front");

  createWelcomeText();
});

/**
 * Initialiser le canvas Fabric.js
 */
function initCanvas() {
  canvas = new fabric.Canvas("canvas", {
    selection: true,
    preserveObjectStacking: true,
  });

  // Force background transparent
  canvas.setBackgroundColor("transparent", canvas.renderAll.bind(canvas));

  resizeCanvasToWrapper();

  // resize responsive
  window.addEventListener("resize", () => {
    resizeCanvasToWrapper();
  });

  // Mise à jour layers panel sur modifications
  canvas.on("selection:created", updateLayersPanel);
  canvas.on("selection:updated", updateLayersPanel);
  canvas.on("selection:cleared", updateLayersPanel);
  canvas.on("object:added", updateLayersPanel);
  canvas.on("object:removed", updateLayersPanel);
  canvas.on("object:modified", updateLayersPanel);
}

function resizeCanvasToWrapper() {
  const wrapper = document.getElementById("canvasWrapper");
  if (!wrapper || !canvas) return;

  const w = wrapper.clientWidth;
  const h = wrapper.clientHeight;

  canvas.setWidth(w);
  canvas.setHeight(h);

  canvas.renderAll();
}

/**
 * Charger le mockup du produit (avec front/back)
 */
function loadProductMockup(productType) {
  const product = products[productType];
  if (!product) return;

  const mockupImg = document.getElementById("mockupImage");
  const canvasWrapper = document.getElementById("canvasWrapper");

  // Label
  const labelEl = document.getElementById("productType");
  if (labelEl) labelEl.textContent = product.label;

  // Position du canvas sur le mockup
  const pos = product.canvasPosition;

  canvasWrapper.style.position = "absolute";
  canvasWrapper.style.top = pos.top;
  canvasWrapper.style.left = pos.left;
  canvasWrapper.style.transform = "translate(-50%, -50%)";
  canvasWrapper.style.width = pos.width + "px";
  canvasWrapper.style.height = pos.height + "px";

  // Resize Fabric canvas
  canvas.setWidth(pos.width);
  canvas.setHeight(pos.height);

  currentProductType = productType;

  // Met l'image selon la vue actuelle
  const src = currentView === "back" ? product.mockupBack : product.mockupFront;
  mockupImg.src = src;
  mockupImg.alt = product.label + " - " + currentView;

  canvas.renderAll();
}

/**
 * Switch View PRO: change SRC + keep design per view
 */
function switchView(view) {
  if (view !== "front" && view !== "back") return;

  // 1) Sauvegarder le design actuel dans designsByView[currentView]
  saveCurrentViewDesign();

  // 2) Changer currentView
  currentView = view;

  // 3) Changer les boutons UI
  document
    .querySelectorAll(".view-btn")
    .forEach((b) => b.classList.remove("active"));
  const activeBtn = document.querySelector(`.view-btn[data-view="${view}"]`);
  if (activeBtn) activeBtn.classList.add("active");

  // 4) Changer l'image mockup (src)
  const product = products[currentProductType];
  const mockupImg = document.getElementById("mockupImage");
  if (product && mockupImg) {
    mockupImg.src = view === "back" ? product.mockupBack : product.mockupFront;
    mockupImg.alt = product.label + " - " + view;
  }

  // 5) Charger le design correspondant à la vue
  loadViewDesign(view);
}

/**
 * Sauvegarder le JSON de la vue actuelle
 */
function saveCurrentViewDesign() {
  if (!canvas) return;

  designsByView[currentView] = JSON.stringify(canvas.toJSON());
}

/**
 * Charger le JSON de la vue demandée
 */
function loadViewDesign(view) {
  if (!canvas) return;

  // clear sans casser la transparence
  canvas.clear();
  canvas.setBackgroundColor("transparent", canvas.renderAll.bind(canvas));

  const saved = designsByView[view];

  if (!saved) {
    // si aucune sauvegarde, laisse vide
    canvas.renderAll();
    return;
  }

  canvas.loadFromJSON(saved, function () {
    canvas.renderAll();
  });
}

/**
 * Initialiser tous les event listeners
 */
function initEventListeners() {
  // Product selector
  document
    .getElementById("productSelect")
    .addEventListener("change", function (e) {
      changeProduct(e.target.value);
    });

  // View toggle (Front/Back) => PRO switchView()
  document.querySelectorAll(".view-btn").forEach((btn) => {
    btn.addEventListener("click", function () {
      const view = this.dataset.view;
      switchView(view);
    });
  });

  // Templates
  document.querySelectorAll(".template-item").forEach((item) => {
    item.addEventListener("click", function () {
      loadTemplate(this.dataset.template);
    });
  });

  // Tools
  document.getElementById("addTextBtn").addEventListener("click", addText);
  document.getElementById("uploadImageBtn").addEventListener("click", () => {
    document.getElementById("imageUpload").click();
  });
  document.getElementById("imageUpload").addEventListener("change", addImage);

  // Shapes submenu
  document
    .getElementById("addShapesBtn")
    .addEventListener("click", showShapesMenu);
  document
    .getElementById("backToMain")
    .addEventListener("click", hideShapesMenu);
  document
    .getElementById("addRectBtn")
    .addEventListener("click", () => addShape("rect"));
  document
    .getElementById("addCircleBtn")
    .addEventListener("click", () => addShape("circle"));
  document
    .getElementById("addTriangleBtn")
    .addEventListener("click", () => addShape("triangle"));
  document
    .getElementById("addStarBtn")
    .addEventListener("click", () => addShape("star"));

  // Color palette swatches
  document.querySelectorAll(".color-swatch").forEach((swatch) => {
    swatch.addEventListener("click", function () {
      const color = this.dataset.color;
      document.getElementById("objColor").value = color;
      changeObjectColor();

      document
        .querySelectorAll(".color-swatch")
        .forEach((s) => s.classList.remove("active"));
      this.classList.add("active");
    });
  });

  // Color controls
  document
    .getElementById("bgColor")
    .addEventListener("change", changeBackground);
  document
    .getElementById("objColor")
    .addEventListener("change", changeObjectColor);

  // Font controls
  document
    .getElementById("fontFamily")
    .addEventListener("change", changeFontFamily);
  document.getElementById("fontSize").addEventListener("input", changeFontSize);
  document.getElementById("opacity").addEventListener("input", changeOpacity);

  // Text style
  document
    .getElementById("boldBtn")
    .addEventListener("click", () => toggleTextStyle("bold"));
  document
    .getElementById("italicBtn")
    .addEventListener("click", () => toggleTextStyle("italic"));
  document
    .getElementById("underlineBtn")
    .addEventListener("click", () => toggleTextStyle("underline"));
  document
    .getElementById("strikeBtn")
    .addEventListener("click", () => toggleTextStyle("linethrough"));

  // Text alignment
  document
    .getElementById("alignLeft")
    .addEventListener("click", () => setTextAlign("left"));
  document
    .getElementById("alignCenter")
    .addEventListener("click", () => setTextAlign("center"));
  document
    .getElementById("alignRight")
    .addEventListener("click", () => setTextAlign("right"));

  // Shadow
  document.getElementById("addShadow").addEventListener("click", addShadow);
  document
    .getElementById("removeShadow")
    .addEventListener("click", removeShadow);

  // Position controls
  document
    .getElementById("bringToFrontBtn")
    .addEventListener("click", bringToFront);
  document
    .getElementById("sendToBackBtn")
    .addEventListener("click", sendToBack);
  document
    .getElementById("duplicateBtn")
    .addEventListener("click", duplicateObject);
  document.getElementById("flipHBtn").addEventListener("click", flipHorizontal);

  // Lock/Delete
  document.getElementById("lockBtn").addEventListener("click", toggleLock);
  document
    .getElementById("deleteBtn")
    .addEventListener("click", deleteSelected);
  document.getElementById("clearBtn").addEventListener("click", clearCanvas);

  // Canvas controls
  document.getElementById("zoomIn").addEventListener("click", () => zoom(1.2));
  document.getElementById("zoomOut").addEventListener("click", () => zoom(0.8));
  document.getElementById("resetZoom").addEventListener("click", resetZoom);
  document.getElementById("gridToggle").addEventListener("click", toggleGrid);

  // Save button
  document.getElementById("saveBtn").addEventListener("click", saveDesign);

  // Keyboard shortcuts
  document.addEventListener("keydown", handleKeyboard);
}

// ================================================
// FONCTIONS DE TEMPLATE
// ================================================
function showShapesMenu() {
  document.querySelector(".tool-section:not(.submenu)").style.display = "none";
  document.getElementById("shapesSubmenu").style.display = "block";
}

function hideShapesMenu() {
  document.querySelector(".tool-section:not(.submenu)").style.display = "block";
  document.getElementById("shapesSubmenu").style.display = "none";
}

function loadTemplate(templateName) {
  if (templateName === "blank") {
    clearCanvas();
    return;
  }

  const template = templates[templateName];
  if (!template) return;

  clearCanvas();

  template.objects.forEach((obj) => {
    let fabricObj;

    if (obj.type === "text") {
      fabricObj = new fabric.IText(obj.text, obj);
    } else if (obj.type === "rect") {
      fabricObj = new fabric.Rect(obj);
    } else if (obj.type === "circle") {
      fabricObj = new fabric.Circle(obj);
    }

    if (fabricObj) {
      canvas.add(fabricObj);
    }
  });

  canvas.renderAll();
}

// ================================================
// FONCTIONS D'AJOUT D'ÉLÉMENTS
// ================================================
function addText() {
  const text = new fabric.IText("Votre Texte", {
    left: canvas.width / 2 - 50,
    top: canvas.height / 2 - 15,
    fontFamily: "Arial",
    fontSize: 30,
    fill: document.getElementById("objColor").value,
    fontWeight: "normal",
  });
  canvas.add(text);
  canvas.setActiveObject(text);
  canvas.renderAll();
}

function addImage(event) {
  const file = event.target.files[0];
  if (!file) return;

  const reader = new FileReader();

  reader.onload = function (e) {
    fabric.Image.fromURL(e.target.result, function (img) {
      const maxWidth = canvas.width * 0.6;
      if (img.width > maxWidth) {
        img.scaleToWidth(maxWidth);
      }

      img.set({
        left: canvas.width / 2,
        top: canvas.height / 2,
        originX: "center",
        originY: "center",
      });
      canvas.add(img);
      canvas.setActiveObject(img);
      canvas.renderAll();
    });
  };

  reader.readAsDataURL(file);
  event.target.value = "";
}

function addShape(type) {
  let shape;
  const color = document.getElementById("objColor").value;
  const centerX = canvas.width / 2;
  const centerY = canvas.height / 2;

  switch (type) {
    case "rect":
      shape = new fabric.Rect({
        width: 150,
        height: 100,
        fill: color,
        originX: "center",
        originY: "center",
      });
      break;
    case "circle":
      shape = new fabric.Circle({
        radius: 60,
        fill: color,
        originX: "center",
        originY: "center",
      });
      break;
    case "triangle":
      shape = new fabric.Triangle({
        width: 100,
        height: 100,
        fill: color,
        originX: "center",
        originY: "center",
      });
      break;
    case "star":
      const points = createStarPoints(5, 50, 25);
      shape = new fabric.Polygon(points, {
        fill: color,
        originX: "center",
        originY: "center",
      });
      break;
  }

  if (shape) {
    shape.set({ left: centerX, top: centerY });
    canvas.add(shape);
    canvas.setActiveObject(shape);
    canvas.renderAll();
  }

  hideShapesMenu();
}

function createStarPoints(points, outerRadius, innerRadius) {
  const step = (Math.PI * 2) / points;
  const halfStep = step / 2;
  const quarterStep = step / 4;
  const pointsArray = [];

  for (let i = 0; i < points; i++) {
    const angle = i * step - quarterStep;
    pointsArray.push({
      x: Math.cos(angle) * outerRadius,
      y: Math.sin(angle) * outerRadius,
    });
    pointsArray.push({
      x: Math.cos(angle + halfStep) * innerRadius,
      y: Math.sin(angle + halfStep) * innerRadius,
    });
  }

  return pointsArray;
}

// ================================================
// FONCTIONS DE MODIFICATION
// ================================================
function changeBackground() {
  // Background canvas (optionnel) - tu peux garder transparent si tu veux
  canvas.backgroundColor = document.getElementById("bgColor").value;
  canvas.renderAll();
}

function changeObjectColor() {
  const activeObject = canvas.getActiveObject();
  if (activeObject) {
    activeObject.set("fill", document.getElementById("objColor").value);
    canvas.renderAll();
  }
}

function changeFontFamily() {
  const activeObject = canvas.getActiveObject();
  if (activeObject && activeObject.type === "i-text") {
    activeObject.set("fontFamily", document.getElementById("fontFamily").value);
    canvas.renderAll();
  }
}

function changeFontSize() {
  const size = document.getElementById("fontSize").value;
  document.getElementById("fontSizeValue").textContent = size;

  const activeObject = canvas.getActiveObject();
  if (activeObject && activeObject.type === "i-text") {
    activeObject.set("fontSize", parseInt(size));
    canvas.renderAll();
  }
}

function changeOpacity() {
  const opacity = document.getElementById("opacity").value / 100;
  document.getElementById("opacityValue").textContent =
    document.getElementById("opacity").value;

  const activeObject = canvas.getActiveObject();
  if (activeObject) {
    activeObject.set("opacity", opacity);
    canvas.renderAll();
  }
}

function toggleTextStyle(style) {
  const activeObject = canvas.getActiveObject();
  if (!activeObject || activeObject.type !== "i-text") return;

  const btn = document.getElementById(style + "Btn");

  switch (style) {
    case "bold":
      const isBold = activeObject.fontWeight === "bold";
      activeObject.set("fontWeight", isBold ? "normal" : "bold");
      btn.classList.toggle("active");
      break;
    case "italic":
      const isItalic = activeObject.fontStyle === "italic";
      activeObject.set("fontStyle", isItalic ? "normal" : "italic");
      btn.classList.toggle("active");
      break;
    case "underline":
      activeObject.set("underline", !activeObject.underline);
      btn.classList.toggle("active");
      break;
    case "linethrough":
      activeObject.set("linethrough", !activeObject.linethrough);
      btn.classList.toggle("active");
      break;
  }

  canvas.renderAll();
}

function setTextAlign(align) {
  const activeObject = canvas.getActiveObject();
  if (activeObject && activeObject.type === "i-text") {
    activeObject.set("textAlign", align);
    canvas.renderAll();
  }
}

function addShadow() {
  const activeObject = canvas.getActiveObject();
  if (activeObject) {
    activeObject.set("shadow", {
      color: "rgba(0,0,0,0.3)",
      blur: 10,
      offsetX: 5,
      offsetY: 5,
    });
    canvas.renderAll();
  }
}

function removeShadow() {
  const activeObject = canvas.getActiveObject();
  if (activeObject) {
    activeObject.set("shadow", null);
    canvas.renderAll();
  }
}

// ================================================
// GESTION DES CALQUES ET POSITION
// ================================================
function bringToFront() {
  const activeObject = canvas.getActiveObject();
  if (activeObject) {
    canvas.bringToFront(activeObject);
    canvas.renderAll();
  }
}

function sendToBack() {
  const activeObject = canvas.getActiveObject();
  if (activeObject) {
    canvas.sendToBack(activeObject);
    canvas.renderAll();
  }
}

function duplicateObject() {
  const activeObject = canvas.getActiveObject();
  if (activeObject) {
    activeObject.clone(function (cloned) {
      cloned.set({
        left: cloned.left + 20,
        top: cloned.top + 20,
      });
      canvas.add(cloned);
      canvas.setActiveObject(cloned);
      canvas.renderAll();
    });
  }
}

function flipHorizontal() {
  const activeObject = canvas.getActiveObject();
  if (activeObject) {
    activeObject.set("flipX", !activeObject.flipX);
    canvas.renderAll();
  }
}

function toggleLock() {
  const activeObject = canvas.getActiveObject();
  const btn = document.getElementById("lockBtn");

  if (activeObject) {
    const isLocked = activeObject.lockMovementX;
    activeObject.set({
      lockMovementX: !isLocked,
      lockMovementY: !isLocked,
      lockScalingX: !isLocked,
      lockScalingY: !isLocked,
      lockRotation: !isLocked,
      selectable: isLocked,
    });

    btn.innerHTML = isLocked
      ? '<i class="fas fa-lock-open"></i> Verrouiller'
      : '<i class="fas fa-lock"></i> Déverrouiller';

    canvas.renderAll();
  }
}

function updateLayersPanel() {
  const layersList = document.getElementById("layersList");
  if (!layersList) return;

  const objects = canvas.getObjects();

  if (objects.length === 0) {
    layersList.innerHTML = `
      <div class="empty-layers">
        <i class="fas fa-layer-group"></i>
        <p>Aucun calque</p>
      </div>
    `;
    return;
  }

  layersList.innerHTML = "";
  objects
    .slice()
    .reverse()
    .forEach((obj) => {
      const layerItem = document.createElement("div");
      layerItem.className = "layer-item";
      if (canvas.getActiveObject() === obj) {
        layerItem.classList.add("active");
      }

      const icon =
        obj.type === "i-text"
          ? "fa-font"
          : obj.type === "image"
            ? "fa-image"
            : "fa-shapes";

      const name =
        obj.type === "i-text"
          ? obj.text.substring(0, 15)
          : obj.type.charAt(0).toUpperCase() + obj.type.slice(1);

      layerItem.innerHTML = `
        <i class="fas ${icon} layer-icon"></i>
        <span class="layer-name">${name}</span>
        <button class="layer-visibility">
          <i class="fas fa-eye"></i>
        </button>
      `;

      layerItem.addEventListener("click", () => {
        canvas.setActiveObject(obj);
        canvas.renderAll();
      });

      layersList.appendChild(layerItem);
    });
}

// ================================================
// CANVAS CONTROLS
// ================================================
function zoom(factor) {
  zoomLevel *= factor;
  zoomLevel = Math.max(0.5, Math.min(2, zoomLevel));

  canvas.setZoom(zoomLevel);
  canvas.renderAll();
}

function resetZoom() {
  zoomLevel = 1;
  canvas.setZoom(1);
  canvas.renderAll();
}

function toggleGrid() {
  const btn = document.getElementById("gridToggle");
  gridEnabled = !gridEnabled;

  if (gridEnabled) {
    btn.classList.add("active");
    drawGrid();
  } else {
    btn.classList.remove("active");
    canvas.renderAll();
  }
}

function drawGrid() {
  const gridSize = 20;

  for (let i = 0; i < canvas.width / gridSize; i++) {
    canvas.add(
      new fabric.Line([i * gridSize, 0, i * gridSize, canvas.height], {
        stroke: "#e9ecef",
        selectable: false,
        evented: false,
      }),
    );
    canvas.add(
      new fabric.Line([0, i * gridSize, canvas.width, i * gridSize], {
        stroke: "#e9ecef",
        selectable: false,
        evented: false,
      }),
    );
  }
}

// ================================================
// ACTIONS
// ================================================
function deleteSelected() {
  const activeObject = canvas.getActiveObject();
  if (activeObject) {
    if (confirm("Voulez-vous vraiment supprimer cet élément ?")) {
      canvas.remove(activeObject);
      canvas.renderAll();
    }
  }
}

function clearCanvas() {
  if (confirm("Voulez-vous vraiment réinitialiser le design ?")) {
    canvas.clear();
    canvas.setBackgroundColor("transparent", canvas.renderAll.bind(canvas));

    // IMPORTANT: vider la vue actuelle seulement
    designsByView[currentView] = null;

    canvas.renderAll();
  }
}

function changeProduct(type) {
  if (confirm("Changer de produit va réinitialiser le design. Continuer ?")) {
    // reset designs front/back
    designsByView.front = null;
    designsByView.back = null;

    canvas.clear();
    canvas.setBackgroundColor("transparent", canvas.renderAll.bind(canvas));

    currentProductType = type;

    // Recharge mockup + position
    loadProductMockup(type);

    // Revenir front par défaut
    switchView("front");
  } else {
    document.getElementById("productSelect").value = currentProductType;
  }
}

function saveDesign() {
  // Sauvegarde design de la vue actuelle avant export
  saveCurrentViewDesign();

  const dataURL = canvas.toDataURL({
    format: "png",
    quality: 1,
  });

  const canvasJSON = JSON.stringify(canvas.toJSON());
  const productType = document.getElementById("productSelect").value;

  console.log("Design sauvegardé !");

  // Télécharger l'image
  const link = document.createElement("a");
  link.download = `design-${productType}-${currentView}-${Date.now()}.png`;
  link.href = dataURL;
  link.click();

  // Envoyer au serveur
  sendToServer(dataURL, canvasJSON, productType);
}

function sendToServer(imageData, canvasData, productType) {
  const data = {
    image: imageData,
    canvas_data: canvasData,
    product_type: productType,
    view: currentView,
  };

  fetch("../api/save-design.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify(data),
  })
    .then((response) => response.json())
    .then((result) => {
      if (result.success) {
        alert("✅ Design sauvegardé avec succès !");
      } else {
        alert("❌ Erreur: " + result.message);
      }
    })
    .catch((error) => {
      console.error("Erreur:", error);
      alert("❌ Erreur de connexion");
    });
}

function handleKeyboard(e) {
  if (
    (e.key === "Delete" || e.key === "Backspace") &&
    canvas.getActiveObject()
  ) {
    e.preventDefault();
    deleteSelected();
  }

  if ((e.ctrlKey || e.metaKey) && e.key === "s") {
    e.preventDefault();
    saveDesign();
  }

  if ((e.ctrlKey || e.metaKey) && e.key === "d") {
    e.preventDefault();
    duplicateObject();
  }
}

function createWelcomeText() {
  setTimeout(() => {
    // Ajoute uniquement si la vue est vide
    if (canvas.getObjects().length > 0) return;

    const text = new fabric.IText("PrintShop", {
      left: canvas.width / 2,
      top: canvas.height / 2,
      fontSize: 50,
      fill: "#667eea",
      fontWeight: "bold",
      originX: "center",
      originY: "center",
    });
    canvas.add(text);
    canvas.renderAll();
  }, 500);
}

function loadDesign(canvasJSON) {
  canvas.loadFromJSON(canvasJSON, function () {
    canvas.renderAll();
  });
}

window.loadDesign = loadDesign;
window.switchView = switchView; // utile si tu veux l'appeler ailleurs
