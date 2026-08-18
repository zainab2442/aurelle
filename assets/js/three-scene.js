/**
 * AURELLE HOUSE — Three.js jewelry rendering engine.
 * Builds stylised, physically-lit 3D jewelry (ring, necklace, bracelet,
 * watch, earrings, pendant) from primitive geometry + PBR materials —
 * no external 3D model files required, so this runs anywhere the CDN
 * modules load.
 */
import * as THREE from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { EffectComposer } from 'three/addons/postprocessing/EffectComposer.js';
import { RenderPass } from 'three/addons/postprocessing/RenderPass.js';
import { UnrealBloomPass } from 'three/addons/postprocessing/UnrealBloomPass.js';
import { OutputPass } from 'three/addons/postprocessing/OutputPass.js';

const GOLD = 0xD4AF37;
const CHAMPAGNE = 0xF0E4C8;

function goldMaterial() {
  return new THREE.MeshPhysicalMaterial({
    color: GOLD,
    metalness: 1,
    roughness: 0.18,
    clearcoat: 0.4,
    clearcoatRoughness: 0.2,
    envMapIntensity: 1.4,
  });
}

function diamondMaterial() {
  return new THREE.MeshPhysicalMaterial({
    color: 0xffffff,
    metalness: 0,
    roughness: 0.02,
    transmission: 1,
    thickness: 0.6,
    ior: 2.4,
    clearcoat: 1,
    envMapIntensity: 2.2,
  });
}

function buildGem(radius = 0.5) {
  const geo = new THREE.OctahedronGeometry(radius, 0);
  return new THREE.Mesh(geo, diamondMaterial());
}

/** Build a jewelry piece group by type, centered at origin. */
function buildJewelry(type) {
  const group = new THREE.Group();
  const gold = goldMaterial();

  switch (type) {
    case 'necklace': {
      const chain = new THREE.TorusGeometry(1.6, 0.035, 16, 100, Math.PI * 1.5);
      const chainMesh = new THREE.Mesh(chain, gold);
      chainMesh.rotation.x = Math.PI / 2;
      chainMesh.rotation.z = Math.PI * 0.65;
      group.add(chainMesh);
      const pendant = buildGem(0.34);
      pendant.position.set(0, -1.55, 0);
      group.add(pendant);
      break;
    }
    case 'bracelet': {
      const band = new THREE.TorusGeometry(1.1, 0.14, 32, 80);
      group.add(new THREE.Mesh(band, gold));
      for (let i = 0; i < 8; i++) {
        const a = (i / 8) * Math.PI * 2;
        const gem = buildGem(0.11);
        gem.position.set(Math.cos(a) * 1.1, Math.sin(a) * 1.1, 0.05);
        group.add(gem);
      }
      break;
    }
    case 'watch': {
      const caseGeo = new THREE.CylinderGeometry(1, 1, 0.35, 48);
      const caseMesh = new THREE.Mesh(caseGeo, gold);
      caseMesh.rotation.x = Math.PI / 2;
      group.add(caseMesh);
      const faceGeo = new THREE.CircleGeometry(0.82, 48);
      const faceMesh = new THREE.Mesh(faceGeo, new THREE.MeshPhysicalMaterial({
        color: 0x0a0a0a, metalness: 0.3, roughness: 0.25, clearcoat: 1,
      }));
      faceMesh.position.z = 0.18;
      group.add(faceMesh);
      const strapGeo = new THREE.BoxGeometry(0.55, 1.8, 0.12);
      const strapMat = new THREE.MeshStandardMaterial({ color: 0x1a1a1a, roughness: 0.7 });
      const strapTop = new THREE.Mesh(strapGeo, strapMat); strapTop.position.set(0, 1.5, 0);
      const strapBottom = new THREE.Mesh(strapGeo, strapMat); strapBottom.position.set(0, -1.5, 0);
      group.add(strapTop, strapBottom);
      break;
    }
    case 'earrings': {
      for (const side of [-1, 1]) {
        const hook = new THREE.TorusGeometry(0.32, 0.03, 12, 40, Math.PI * 1.3);
        const hookMesh = new THREE.Mesh(hook, gold);
        hookMesh.position.set(side * 0.55, 0.5, 0);
        hookMesh.rotation.z = side > 0 ? 0.5 : Math.PI - 0.5;
        group.add(hookMesh);
        const gem = buildGem(0.22);
        gem.position.set(side * 0.55, -0.05, 0);
        group.add(gem);
      }
      break;
    }
    case 'pendant': {
      const bail = new THREE.TorusGeometry(0.18, 0.035, 12, 30);
      const bailMesh = new THREE.Mesh(bail, gold);
      bailMesh.position.y = 0.45;
      group.add(bailMesh);
      const gem = buildGem(0.5);
      group.add(gem);
      break;
    }
    case 'ring':
    default: {
      const band = new THREE.TorusGeometry(0.75, 0.11, 32, 100);
      const bandMesh = new THREE.Mesh(band, gold);
      bandMesh.rotation.x = Math.PI / 2;
      group.add(bandMesh);
      const gem = buildGem(0.42);
      gem.position.y = 0.62;
      group.add(gem);
      for (let i = -2; i <= 2; i++) {
        if (i === 0) continue;
        const small = buildGem(0.1);
        small.position.set(i * 0.16, 0.42 - Math.abs(i) * 0.05, 0);
        group.add(small);
      }
      break;
    }
  }
  return group;
}

/**
 * Create a self-contained, animated jewelry scene inside `container`.
 * options: { type, autoRotate, interactive, cameraDistance, bloom }
 */
export function createJewelryScene(container, options = {}) {
  const {
    type = 'ring',
    autoRotate = true,
    interactive = true,
    cameraDistance = 3.4,
    bloom = true,
  } = options;

  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(38, 1, 0.1, 100);
  camera.position.set(0, 0.3, cameraDistance);

  const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.1;
  container.appendChild(renderer.domElement);

  // Environment lighting for realistic PBR reflections without HDR files.
  const pmrem = new THREE.PMREMGenerator(renderer);
  scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;

  const key = new THREE.PointLight(GOLD, 60, 20);
  key.position.set(3, 4, 3);
  const rim = new THREE.PointLight(0x8fb4ff, 20, 20);
  rim.position.set(-4, 1, -3);
  const fill = new THREE.AmbientLight(0xffffff, 0.4);
  scene.add(key, rim, fill);

  const jewelry = buildJewelry(type);
  scene.add(jewelry);

  let composer = null;
  if (bloom) {
    composer = new EffectComposer(renderer);
    composer.addPass(new RenderPass(scene, camera));
    const bloomPass = new UnrealBloomPass(new THREE.Vector2(1, 1), 0.55, 0.4, 0.85);
    composer.addPass(bloomPass);
    composer.addPass(new OutputPass());
  }

  let targetRotX = 0.15;
  let targetRotY = 0;
  let dragging = false;
  let lastX = 0, lastY = 0;

  function onPointerMove(e) {
    const rect = container.getBoundingClientRect();
    const x = ((e.clientX ?? e.touches?.[0]?.clientX ?? rect.width / 2) - rect.left) / rect.width;
    const y = ((e.clientY ?? e.touches?.[0]?.clientY ?? rect.height / 2) - rect.top) / rect.height;
    if (!dragging) {
      targetRotY = (x - 0.5) * 1.1;
      targetRotX = 0.15 + (y - 0.5) * 0.6;
    } else {
      const dx = (e.clientX ?? e.touches?.[0]?.clientX) - lastX;
      const dy = (e.clientY ?? e.touches?.[0]?.clientY) - lastY;
      targetRotY += dx * 0.01;
      targetRotX += dy * 0.01;
      lastX = e.clientX ?? e.touches?.[0]?.clientX;
      lastY = e.clientY ?? e.touches?.[0]?.clientY;
    }
  }

  if (interactive) {
    container.addEventListener('pointermove', onPointerMove);
    container.addEventListener('pointerdown', (e) => {
      dragging = true;
      lastX = e.clientX; lastY = e.clientY;
    });
    window.addEventListener('pointerup', () => (dragging = false));
  }

  function resize() {
    const w = container.clientWidth || 1;
    const h = container.clientHeight || 1;
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    renderer.setSize(w, h);
    if (composer) composer.setSize(w, h);
  }
  const resizeObserver = new ResizeObserver(resize);
  resizeObserver.observe(container);
  resize();

  let rafId;
  const clock = new THREE.Clock();
  function animate() {
    rafId = requestAnimationFrame(animate);
    const dt = clock.getDelta();
    if (autoRotate && !dragging) targetRotY += dt * 0.25;
    jewelry.rotation.y += (targetRotY - jewelry.rotation.y) * 0.06;
    jewelry.rotation.x += (targetRotX - jewelry.rotation.x) * 0.06;
    key.position.x = 3 * Math.cos(performance.now() * 0.0002);
    if (composer) composer.render();
    else renderer.render(scene, camera);
  }
  animate();

  return {
    destroy() {
      cancelAnimationFrame(rafId);
      resizeObserver.disconnect();
      container.removeEventListener('pointermove', onPointerMove);
      renderer.dispose();
      pmrem.dispose();
      if (container.contains(renderer.domElement)) container.removeChild(renderer.domElement);
    },
    setCameraDistance(d) { camera.position.z = d; },
  };
}
