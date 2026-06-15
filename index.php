<?php
require_once "conexion.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";

    if ($accion === "crear") {
        $logo = "";
        if (!empty($_FILES["logo"]["name"])) {
            $ext  = pathinfo($_FILES["logo"]["name"], PATHINFO_EXTENSION);
            $logo = uniqid() . "." . $ext;
            move_uploaded_file($_FILES["logo"]["tmp_name"], "uploads/logos/" . $logo);
        }
        $stmt = $pdo->prepare("INSERT INTO canales(numero,nombre,logo,activo) VALUES (?,?,?,?)");
        $stmt->execute([$_POST["numero"], $_POST["nombre"], $logo, $_POST["activo"]]);
        header("Location: index.php"); exit;
    }

    if ($accion === "editar") {
        $id   = $_POST["id"];
        $stmt = $pdo->prepare("SELECT logo FROM canales WHERE id=?");
        $stmt->execute([$id]);
        $old  = $stmt->fetch(PDO::FETCH_ASSOC);
        $logo = $old["logo"];
        if (!empty($_FILES["logo"]["name"])) {
            $ext  = pathinfo($_FILES["logo"]["name"], PATHINFO_EXTENSION);
            $logo = uniqid() . "." . $ext;
            move_uploaded_file($_FILES["logo"]["tmp_name"], "uploads/logos/" . $logo);
        }
        $stmt = $pdo->prepare("UPDATE canales SET numero=?, nombre=?, logo=?, activo=? WHERE id=?");
        $stmt->execute([$_POST["numero"], $_POST["nombre"], $logo, $_POST["activo"], $id]);
        header("Location: index.php"); exit;
    }

    if ($accion === "eliminar") {
        $stmt = $pdo->prepare("DELETE FROM canales WHERE id=?");
        $stmt->execute([$_POST["id"]]);
        header("Location: index.php"); exit;
    }
}

$q = trim($_GET["q"] ?? "");
if ($q !== "") {
    $stmt = $pdo->prepare("SELECT * FROM canales WHERE nombre LIKE ? OR numero LIKE ? ORDER BY numero ASC");
    $stmt->execute(["%$q%", "%$q%"]);
    $canales = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $canales = $pdo->query("SELECT * FROM canales ORDER BY numero ASC")->fetchAll(PDO::FETCH_ASSOC);
}

$activos   = array_filter($canales, fn($c) => $c["activo"] == 1);
$inactivos = count($canales) - count($activos);

/* ── Paginación ── */
$porPagina = 10;
$pagina    = max(1, (int)($_GET["p"] ?? 1));
if ($q !== "") {
    $paginados = $canales;
    $totalPags = 1;
    $pagina    = 1;
} else {
    $totalPags = max(1, (int)ceil(count($canales) / $porPagina));
    $pagina    = min($pagina, $totalPags);
    $offset    = ($pagina - 1) * $porPagina;
    $paginados = array_slice($canales, $offset, $porPagina);
}

/* Todos los canales para la cartilla (solo activos) */
$activosArr = array_values($activos);

/* ══════════════════════════════════════════════
   CONFIGURACIÓN DE LA CARTILLA
   Cambia estas rutas para personalizar logo y fondo.
   Deben ser rutas relativas desde index.php.
══════════════════════════════════════════════ */
define('CARTILLA_TITULO',    'Lista de Canales');
define('CARTILLA_SUBTITULO', 'Guía de Programación');
define('CARTILLA_LOGO',      'uploads/branding/logo.png');   // ruta al logo de empresa
define('CARTILLA_FONDO',     'uploads/branding/fondo.jpg');  // ruta a imagen de fondo

/* Convertir imagen local a base64 inline para evitar CORS en html2canvas */
function imagenBase64(string $ruta): string {
    $path = __DIR__ . '/' . ltrim($ruta, '/');
    if (!file_exists($path) || !is_file($path)) return '';
    $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $mime = match($ext) {
        'png'       => 'image/png',
        'jpg','jpeg'=> 'image/jpeg',
        'gif'       => 'image/gif',
        'webp'      => 'image/webp',
        'svg'       => 'image/svg+xml',
        default     => 'image/png'
    };
    return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
}

$cartillaLogoB64 = imagenBase64(CARTILLA_LOGO);
$cartillaFondoB64 = imagenBase64(CARTILLA_FONDO);

/* Pre-convertir logos de canales a base64 para la cartilla */
foreach ($activosArr as &$c) {
    $c['logo_b64'] = $c['logo'] ? imagenBase64('uploads/logos/' . $c['logo']) : '';
}
unset($c);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cartilla TV Pro</title>
<link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>📺</text></svg>">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

<style>
* { font-family:'Inter',sans-serif; box-sizing:border-box; }
body { background:#0F172A; margin:0; }

/* ── Signal bars ── */
.signal-bars { display:flex; align-items:flex-end; gap:3px; height:22px; }
.signal-bars span { width:5px; border-radius:2px; background:#7C3AED; animation:pulse-bar 1.4s ease-in-out infinite; }
.signal-bars span:nth-child(1){height:6px; animation-delay:0s;   opacity:.4;}
.signal-bars span:nth-child(2){height:10px;animation-delay:.15s; opacity:.6;}
.signal-bars span:nth-child(3){height:14px;animation-delay:.3s;  opacity:.8;}
.signal-bars span:nth-child(4){height:18px;animation-delay:.45s; opacity:1;}
.signal-bars span:nth-child(5){height:22px;animation-delay:.6s;  opacity:1; background:#06B6D4;}
@keyframes pulse-bar{0%,100%{opacity:.3}50%{opacity:1}}

/* ── Glass ── */
.glass{background:rgba(30,41,59,.85);backdrop-filter:blur(12px);border:1px solid rgba(124,58,237,.18);}
.stat-card{transition:transform .2s,box-shadow .2s;}
.stat-card:hover{transform:translateY(-3px);box-shadow:0 8px 32px rgba(124,58,237,.25);}
.trow{transition:background .15s;}
.trow:hover{background:rgba(124,58,237,.08)!important;}

/* ── Buttons ── */
.btn{display:inline-flex;align-items:center;gap:7px;padding:9px 20px;border-radius:10px;
     font-weight:600;font-size:.875rem;cursor:pointer;transition:filter .15s,transform .1s;border:none;}
.btn:hover{filter:brightness(1.12);}
.btn:active{transform:scale(.97);}
.btn-violet{background:linear-gradient(135deg,#7C3AED,#6D28D9);color:#fff;}
.btn-cyan  {background:linear-gradient(135deg,#06B6D4,#0891B2);color:#fff;}
.btn-amber {background:linear-gradient(135deg,#F59E0B,#D97706);color:#fff;}
.btn-red   {background:linear-gradient(135deg,#EF4444,#DC2626);color:#fff;}
.btn-blue  {background:linear-gradient(135deg,#3B82F6,#2563EB);color:#fff;}
.btn-ghost {background:rgba(30,41,59,.9);color:#94A3B8;border:1px solid rgba(124,58,237,.2);}
.btn-ghost:hover{color:#fff;border-color:#7C3AED;filter:none;background:rgba(124,58,237,.15);}
.btn-ghost.active-page{background:linear-gradient(135deg,#7C3AED,#6D28D9);color:#fff;border-color:transparent;}
.btn-sm{padding:7px 14px;font-size:.8rem;border-radius:8px;}

/* ── Modals ── */
.modal-backdrop{display:none;position:fixed;inset:0;background:rgba(0,0,0,.8);
  backdrop-filter:blur(5px);z-index:50;align-items:center;justify-content:center;}
.modal-backdrop.open{display:flex;}
.modal-box{background:#1E293B;border:1px solid rgba(124,58,237,.3);border-radius:18px;
  padding:24px 20px;width:100%;position:relative;animation:modal-in .22s ease;box-sizing:border-box;}
@keyframes modal-in{from{opacity:0;transform:scale(.94) translateY(12px)}to{opacity:1;transform:scale(1) translateY(0)}}

/* ── Fields ── */
.field{width:100%;background:#0F172A;border:1px solid rgba(124,58,237,.3);color:#E2E8F0;
  border-radius:10px;padding:10px 14px;font-size:.9rem;transition:border-color .15s;outline:none;}
.field:focus{border-color:#7C3AED;box-shadow:0 0 0 3px rgba(124,58,237,.15);}
.field::placeholder{color:#475569;}

/* ── Badges ── */
.badge-active  {background:rgba(16,185,129,.15);color:#34D399;border:1px solid rgba(16,185,129,.3);
  border-radius:999px;padding:3px 12px;font-size:.78rem;font-weight:600;}
.badge-inactive{background:rgba(239,68,68,.12);color:#F87171;border:1px solid rgba(239,68,68,.25);
  border-radius:999px;padding:3px 12px;font-size:.78rem;font-weight:600;}

/* ── Scrollbar ── */
::-webkit-scrollbar{width:6px;}
::-webkit-scrollbar-track{background:#0F172A;}
::-webkit-scrollbar-thumb{background:#334155;border-radius:3px;}

/* ── File input ── */
input[type="file"].field{cursor:pointer;}
input[type="file"]::file-selector-button{
  background:linear-gradient(135deg,#7C3AED,#6D28D9);
  color:#fff;border:none;padding:5px 12px;border-radius:6px;
  font-size:.8rem;cursor:pointer;margin-right:10px;}

/* ── Buscador ── */
.search-wrap{position:relative;}
.search-wrap .search-icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#475569;font-size:.85rem;pointer-events:none;}

/* ── Logo preview en editar ── */
#elogoPreview{width:80px;height:80px;border-radius:14px;object-fit:contain;
  border:2px solid rgba(124,58,237,.4);background:#0F172A;padding:4px;display:none;}

/* ══════════════════════════════════════════════
   CARTILLA — estilo tipo grilla profesional
══════════════════════════════════════════════ */
#cartilla-wrapper {
  /* Fondo teal/turquesa como la referencia */
  background: linear-gradient(160deg, #006A6A 0%, #007A8A 40%, #005F7A 100%);
  border-radius: 20px;
  padding: 28px 20px 22px;
  position: relative;
  overflow: hidden;
  width: 100%;
  box-sizing: border-box;
}

/* Decoración de fondo sutil */
#cartilla-wrapper::before {
  content:'';
  position:absolute;inset:0;
  background: radial-gradient(ellipse at 20% 10%, rgba(255,255,255,.08) 0%, transparent 60%),
              radial-gradient(ellipse at 80% 90%, rgba(0,0,0,.15) 0%, transparent 60%);
  pointer-events:none;
}

/* Header de la cartilla */
.cartilla-header {
  text-align:center;
  margin-bottom:24px;
  position:relative;
  z-index:1;
}
.cartilla-logo-img {
  width:72px;height:72px;object-fit:contain;margin:0 auto 10px;display:block;
  filter:drop-shadow(0 2px 8px rgba(0,0,0,.35));
}
.cartilla-logo-placeholder {
  width:64px;height:64px;border-radius:50%;background:rgba(255,255,255,.15);
  display:flex;align-items:center;justify-content:center;margin:0 auto 10px;
  color:#fff;font-size:1.8rem;
}
.cartilla-title {
  color:#fff;
  font-size:2rem;
  font-weight:900;
  letter-spacing:-.03em;
  text-shadow:0 2px 8px rgba(0,0,0,.3);
  line-height:1.1;
}
.cartilla-subtitle {
  color:rgba(255,255,255,.75);
  font-size:.8rem;
  font-weight:500;
  letter-spacing:.06em;
  text-transform:uppercase;
  margin-top:4px;
}

/* Imagen de fondo personalizada de la cartilla */
#cartilla-bg-img {
  position:absolute;inset:0;width:100%;height:100%;object-fit:cover;
  opacity:.18;border-radius:20px;pointer-events:none;z-index:0;
}

/* Grid de canales — 10 columnas fijas */
.cartilla-grid {
  display: grid;
  grid-template-columns: repeat(10, minmax(0, 1fr));
  gap: 8px;
  position: relative;
  z-index: 1;
  width: 100%;
}

/* Card individual */
.ccard {
  background: rgba(0,0,0,.32);
  border: 1px solid rgba(255,255,255,.15);
  border-radius: 10px;
  padding: 8px 6px 8px;
  text-align: center;
  transition: background .15s, transform .15s;
  cursor: default;
  min-width: 0;        /* evita desbordamiento */
  overflow: hidden;
}
.ccard:hover {
  background: rgba(255,255,255,.12);
  transform: translateY(-2px);
}

/* Contenedor del logo dentro de la card */
.ccard-logo {
  width: 100%;
  aspect-ratio: 1 / 1;
  margin: 0 auto 5px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  overflow: hidden;
  background: rgba(255,255,255,.08);
}
.ccard-logo img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  padding: 4px;
}
.ccard-num {
  color: #fff;
  font-size: .7rem;
  font-weight: 800;
  letter-spacing: -.01em;
  line-height: 1;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  display: block;
  width: 100%;
}

/* Pie de cartilla */
.cartilla-footer {
  margin-top:20px;
  text-align:center;
  color:rgba(255,255,255,.45);
  font-size:.65rem;
  letter-spacing:.12em;
  text-transform:uppercase;
  font-style:italic;
  position:relative;
  z-index:1;
}

/* ── Tabla: logo completo ── */
.logo-cell {
  width: 64px; height: 64px;
  border-radius: 12px;
  overflow: hidden;
  border: 1px solid rgba(124,58,237,.2);
  background: #fff;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}
.logo-cell img {
  width: 100%; height: 100%;
  object-fit: contain;
  padding: 5px;
}
.logo-cell-empty {
  width:64px;height:64px;border-radius:12px;
  background:rgba(15,23,42,.8);border:1px solid rgba(124,58,237,.2);
  display:flex;align-items:center;justify-content:center;color:#475569;
  flex-shrink:0;
}

/* ── Upload preview zona ── */
.upload-zone {
  border: 2px dashed rgba(124,58,237,.35);
  border-radius: 12px;
  padding: 14px;
  text-align: center;
  cursor: pointer;
  transition: border-color .2s, background .2s;
  background: rgba(124,58,237,.04);
}
.upload-zone:hover { border-color:#7C3AED; background:rgba(124,58,237,.1); }
.upload-zone input { display:none; }
</style>
</head>
<body>

<!-- ═══════════════ HEADER ═══════════════ -->
<header style="background:linear-gradient(135deg,#1E1B4B 0%,#1E293B 100%); border-bottom:1px solid rgba(124,58,237,.25);">
  <div class="max-w-7xl mx-auto px-6 py-5 flex justify-between items-center">
    <div class="flex items-center gap-4">
      <div class="signal-bars"><span></span><span></span><span></span><span></span><span></span></div>
      <div>
        <a href="index.php" style="font-weight:800;font-size:1.4rem;color:#fff;text-decoration:none;letter-spacing:-.02em;">
          Cartilla <span style="color:#7C3AED;">TV</span> <span style="color:#06B6D4;font-weight:300;">Pro</span>
        </a>
        <p class="text-xs text-slate-400 mt-0.5 tracking-wide">Sistema de gestión de canales</p>
      </div>
    </div>
    <div class="flex gap-3">
      <button class="btn btn-violet" onclick="openModal('modalCreate')">
        <i class="fa fa-plus text-xs"></i> Nuevo Canal
      </button>
      <button class="btn btn-cyan" onclick="openModal('modalCartilla')">
        <i class="fa fa-table-cells text-xs"></i> Ver Cartilla
      </button>
    </div>
  </div>
</header>

<!-- ═══════════════ MAIN ═══════════════ -->
<main class="max-w-7xl mx-auto px-6 py-8">

  <!-- STATS -->
  <div class="grid grid-cols-2 gap-4 mb-8" style="max-width:480px;">
    <div class="glass rounded-2xl p-5 stat-card">
      <div class="flex items-center gap-3 mb-3">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center" style="background:rgba(124,58,237,.18);">
          <i class="fa fa-layer-group text-sm" style="color:#A78BFA;"></i>
        </div>
        <span class="text-xs text-slate-400 font-medium uppercase tracking-widest">Total</span>
      </div>
      <div class="text-4xl font-bold text-white"><?= count($canales) ?></div>
      <div class="text-xs text-slate-500 mt-1">canales registrados</div>
    </div>
    <div class="glass rounded-2xl p-5 stat-card">
      <div class="flex items-center gap-3 mb-3">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center" style="background:rgba(16,185,129,.15);">
          <i class="fa fa-signal text-sm" style="color:#34D399;"></i>
        </div>
        <span class="text-xs text-slate-400 font-medium uppercase tracking-widest">Activos</span>
      </div>
      <div class="text-4xl font-bold text-white"><?= count($activos) ?></div>
      <div class="text-xs text-slate-500 mt-1">en transmisión</div>
    </div>
  </div>

  <!-- TABLA -->
  <section id="lista-canales" class="glass rounded-2xl overflow-hidden">

    <!-- Cabecera tabla -->
    <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
         style="border-bottom:1px solid rgba(124,58,237,.18);">
      <div>
        <h2 class="text-white font-semibold text-lg">Lista de Canales</h2>
        <p class="text-slate-500 text-xs mt-0.5" id="contadorInfo">
          <?= count($canales) ?> canales en total
        </p>
      </div>
      <!-- Buscador -->
      <div class="search-wrap" style="width:270px;">
        <span class="search-icon"><i class="fa fa-magnifying-glass"></i></span>
        <input id="buscador" type="text" placeholder="Buscar por nombre o número…"
               class="field" style="padding-left:40px;">
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full">
        <thead>
          <tr style="background:rgba(15,23,42,.6);">
            <th class="px-6 py-4 text-left text-xs font-semibold text-slate-400 uppercase tracking-widest">Logo</th>
            <th class="px-4 py-4 text-left text-xs font-semibold text-slate-400 uppercase tracking-widest">#</th>
            <th class="px-4 py-4 text-left text-xs font-semibold text-slate-400 uppercase tracking-widest">Canal</th>
            <th class="px-4 py-4 text-left text-xs font-semibold text-slate-400 uppercase tracking-widest">Estado</th>
            <th class="px-4 py-4 text-center text-xs font-semibold text-slate-400 uppercase tracking-widest">Acciones</th>
          </tr>
        </thead>
        <tbody id="tablaBody">
          <?php if(empty($canales)): ?>
          <tr>
            <td colspan="5" class="px-6 py-16 text-center">
              <i class="fa fa-tv text-4xl mb-4 block" style="color:#334155;"></i>
              <p class="text-slate-500 text-sm">Sin canales registrados.</p>
              <button onclick="openModal('modalCreate')" class="btn btn-violet btn-sm mt-4">
                <i class="fa fa-plus text-xs"></i> Agregar el primero
              </button>
            </td>
          </tr>
          <?php else: ?>
          <?php foreach($paginados as $c): ?>
          <tr class="trow"
              data-nombre="<?= strtolower(htmlspecialchars($c['nombre'])) ?>"
              data-numero="<?= htmlspecialchars($c['numero']) ?>"
              style="border-top:1px solid rgba(30,41,59,.9);">

            <!-- Logo -->
            <td class="px-6 py-3">
              <?php if($c["logo"]): ?>
              <div class="logo-cell">
                <img src="uploads/logos/<?= htmlspecialchars($c['logo']) ?>"
                     alt="<?= htmlspecialchars($c['nombre']) ?>"
                     onerror="this.parentElement.outerHTML='<div class=\'logo-cell-empty\'><i class=\'fa fa-image\'></i></div>'">
              </div>
              <?php else: ?>
              <div class="logo-cell-empty"><i class="fa fa-image"></i></div>
              <?php endif; ?>
            </td>

            <!-- Número -->
            <td class="px-4 py-3">
              <span class="text-white font-bold text-lg"><?= htmlspecialchars($c['numero']) ?></span>
            </td>

            <!-- Nombre -->
            <td class="px-4 py-3">
              <span class="text-slate-200 font-medium"><?= htmlspecialchars($c['nombre']) ?></span>
            </td>

            <!-- Estado -->
            <td class="px-4 py-3">
              <?php if($c["activo"]): ?>
              <span class="badge-active"><i class="fa fa-circle text-xs mr-1"></i>Activo</span>
              <?php else: ?>
              <span class="badge-inactive"><i class="fa fa-circle text-xs mr-1"></i>Inactivo</span>
              <?php endif; ?>
            </td>

            <!-- Acciones -->
            <td class="px-4 py-3">
              <div class="flex gap-2 justify-center">
                <button class="btn btn-amber btn-sm"
                  onclick="edit('<?= $c['id'] ?>','<?= addslashes($c['numero']) ?>','<?= addslashes($c['nombre']) ?>','<?= $c['activo'] ?>','<?= htmlspecialchars($c['logo']) ?>')">
                  <i class="fa fa-pen text-xs"></i> Editar
                </button>
                <form method="POST" onsubmit="return confirm('¿Eliminar este canal?')">
                  <input type="hidden" name="accion" value="eliminar">
                  <input type="hidden" name="id" value="<?= $c['id'] ?>">
                  <button type="submit" class="btn btn-red btn-sm">
                    <i class="fa fa-trash text-xs"></i>
                  </button>
                </form>
              </div>
            </td>

          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Footer paginación -->
    <?php if(!empty($canales)): ?>
    <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
         style="border-top:1px solid rgba(30,41,59,.9);">

      <div class="text-xs text-slate-500">
        Página <span class="text-white font-semibold"><?= $pagina ?></span> de
        <span class="text-white font-semibold"><?= $totalPags ?></span>
        &nbsp;·&nbsp; Mostrando
        <span class="text-white font-semibold"><?= count($paginados) ?></span> de
        <span class="text-white font-semibold"><?= count($canales) ?></span>
        &nbsp;·&nbsp;
        <span style="color:#34D399;"><?= count($activos) ?> activo<?= count($activos)!=1?'s':'' ?></span>
        &nbsp;·&nbsp;
        <span style="color:#F87171;"><?= $inactivos ?> inactivo<?= $inactivos!=1?'s':'' ?></span>
      </div>

      <?php if($totalPags > 1): ?>
      <div class="flex items-center gap-1" id="paginacion">
        <?php if($pagina > 1): ?>
        <a href="?p=<?= $pagina-1 ?>#lista-canales" class="btn btn-ghost btn-sm">
          <i class="fa fa-chevron-left text-xs"></i>
        </a>
        <?php endif; ?>

        <?php
        $ini = max(1, $pagina-2);
        $fin = min($totalPags, $pagina+2);
        if($ini > 1): ?>
          <a href="?p=1#lista-canales" class="btn btn-ghost btn-sm">1</a>
          <?php if($ini > 2): ?><span class="text-slate-600 px-1">…</span><?php endif; ?>
        <?php endif; ?>

        <?php for($i=$ini; $i<=$fin; $i++): ?>
        <a href="?p=<?=$i?>#lista-canales" class="btn btn-ghost btn-sm <?= $i==$pagina?'active-page':'' ?>">
          <?= $i ?>
        </a>
        <?php endfor; ?>

        <?php if($fin < $totalPags): ?>
          <?php if($fin < $totalPags-1): ?><span class="text-slate-600 px-1">…</span><?php endif; ?>
          <a href="?p=<?=$totalPags?>#lista-canales" class="btn btn-ghost btn-sm"><?= $totalPags ?></a>
        <?php endif; ?>

        <?php if($pagina < $totalPags): ?>
        <a href="?p=<?= $pagina+1 ?>#lista-canales" class="btn btn-ghost btn-sm">
          <i class="fa fa-chevron-right text-xs"></i>
        </a>
        <?php endif; ?>
      </div>
      <?php endif; ?>

    </div>
    <?php endif; ?>

  </section>
</main>


<!-- ════════════════════════════════════════════
     MODAL: CARTILLA
════════════════════════════════════════════ -->
<div id="modalCartilla" class="modal-backdrop">
  <div class="modal-box" style="max-width:1300px; max-height:92vh; overflow-y:auto; overflow-x:hidden;">

    <button onclick="closeModal('modalCartilla')"
      class="absolute top-4 right-4 w-9 h-9 rounded-full flex items-center justify-center text-slate-400 hover:text-white hover:bg-red-500 transition-all" style="z-index:2;">
      <i class="fa fa-xmark"></i>
    </button>

    <!-- Controles de personalización -->
    <div class="flex items-center gap-3 mb-5">
      <div class="w-10 h-10 rounded-xl flex items-center justify-center" style="background:rgba(6,182,212,.15);">
        <i class="fa fa-table-cells" style="color:#06B6D4;"></i>
      </div>
      <div>
        <h2 class="text-white font-bold text-xl">Cartilla de Canales</h2>
        <p class="text-slate-500 text-xs"><?= count($activos) ?> canales activos · 10 columnas</p>
      </div>
    </div>

    <!-- Info panel -->
    <div class="glass rounded-xl p-4 mb-5 flex flex-wrap items-center gap-4">
      <div class="flex items-center gap-3">
        <?php if($cartillaLogoB64): ?>
        <img src="<?= $cartillaLogoB64 ?>" style="height:40px;object-fit:contain;border-radius:8px;" alt="Logo">
        <?php else: ?>
        <div class="w-10 h-10 rounded-lg flex items-center justify-center" style="background:rgba(124,58,237,.15);">
          <i class="fa fa-image text-slate-500"></i>
        </div>
        <?php endif; ?>
        <div>
          <p class="text-white text-sm font-semibold">
            <?= htmlspecialchars(CARTILLA_TITULO) ?>
          </p>
          <p class="text-slate-500 text-xs"><?= htmlspecialchars(CARTILLA_SUBTITULO) ?></p>
        </div>
      </div>
      <div class="ml-auto flex items-center gap-2 text-xs text-slate-500">
        <i class="fa fa-circle-info"></i>
        Para cambiar logo o fondo edita las constantes en <code class="text-violet-400">index.php</code>
      </div>
    </div>

    <!-- ══ CARTILLA DESCARGABLE ══ -->
    <div id="cartilla-wrapper">

      <!-- Imagen de fondo en base64 directamente desde PHP -->
      <?php if($cartillaFondoB64): ?>
      <img id="cartilla-bg-img" src="<?= $cartillaFondoB64 ?>" alt="">
      <?php endif; ?>

      <!-- Header -->
      <div class="cartilla-header">
        <!-- Logo empresa en base64 -->
        <?php if($cartillaLogoB64): ?>
        <div style="margin-bottom:12px;">
          <img src="<?= $cartillaLogoB64 ?>" class="cartilla-logo-img" alt="Logo empresa">
        </div>
        <?php endif; ?>

        <div class="cartilla-title"><?= htmlspecialchars(CARTILLA_TITULO) ?></div>
        <div class="cartilla-subtitle"><?= htmlspecialchars(CARTILLA_SUBTITULO) ?></div>
        <div style="width:50px;height:3px;background:linear-gradient(90deg,rgba(255,255,255,.6),rgba(255,255,255,.1));
                    border-radius:2px;margin:10px auto 0;"></div>
      </div>

      <!-- Grid 10 columnas — logos ya en base64 desde PHP -->
      <div class="cartilla-grid">
        <?php foreach($activosArr as $c): ?>
        <div class="ccard">
          <div class="ccard-logo">
            <?php if($c["logo_b64"]): ?>
            <img src="<?= $c['logo_b64'] ?>"
                 alt="<?= htmlspecialchars($c['nombre']) ?>"
                 onerror="this.parentElement.innerHTML='<i class=\'fa fa-tv\' style=\'color:#fff;opacity:.4;font-size:1.1rem;\'></i>'">
            <?php elseif($c["logo"]): ?>
            <img src="uploads/logos/<?= htmlspecialchars($c['logo']) ?>"
                 alt="<?= htmlspecialchars($c['nombre']) ?>"
                 onerror="this.parentElement.innerHTML='<i class=\'fa fa-tv\' style=\'color:#fff;opacity:.4;font-size:1.1rem;\'></i>'">
            <?php else: ?>
            <i class="fa fa-tv" style="color:#fff;opacity:.4;font-size:1.1rem;"></i>
            <?php endif; ?>
          </div>
          <div class="ccard-num"><?= htmlspecialchars($c['numero']) ?></div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Pie -->
      <div class="cartilla-footer">
        *la grilla puede sufrir cambios sin previo aviso
      </div>

    </div><!-- /cartilla-wrapper -->

    <div class="flex justify-end mt-5">
      <button onclick="downloadCartilla()" class="btn btn-cyan">
        <i class="fa fa-download"></i> Descargar PNG
      </button>
    </div>

  </div>
</div>


<!-- ════════════════ MODAL: CREATE ════════════════ -->
<div id="modalCreate" class="modal-backdrop">
  <form method="POST" enctype="multipart/form-data" class="modal-box" style="max-width:420px;">
    <button type="button" onclick="closeModal('modalCreate')"
      class="absolute top-4 right-4 w-9 h-9 rounded-full flex items-center justify-center text-slate-400 hover:text-white hover:bg-red-500 transition-all">
      <i class="fa fa-xmark"></i>
    </button>
    <div class="flex items-center gap-3 mb-6">
      <div class="w-10 h-10 rounded-xl flex items-center justify-center" style="background:rgba(124,58,237,.18);">
        <i class="fa fa-plus" style="color:#A78BFA;"></i>
      </div>
      <h2 class="text-white font-bold text-xl">Nuevo Canal</h2>
    </div>
    <input type="hidden" name="accion" value="crear">
    <div class="flex flex-col gap-3">
      <div>
        <label class="block text-xs font-medium text-slate-400 mb-1.5 uppercase tracking-wider">Número de canal</label>
        <input name="numero" placeholder="Ej. 2, 4, 7…" required class="field">
      </div>
      <div>
        <label class="block text-xs font-medium text-slate-400 mb-1.5 uppercase tracking-wider">Nombre del canal</label>
        <input name="nombre" placeholder="Ej. Canal Nacional" required class="field">
      </div>
      <div>
        <label class="block text-xs font-medium text-slate-400 mb-1.5 uppercase tracking-wider">Logo</label>
        <input type="file" name="logo" accept="image/*" class="field">
      </div>
      <div>
        <label class="block text-xs font-medium text-slate-400 mb-1.5 uppercase tracking-wider">Estado</label>
        <select name="activo" class="field">
          <option value="1">Activo</option>
          <option value="0">Inactivo</option>
        </select>
      </div>
    </div>
    <button type="submit" class="btn btn-violet w-full mt-6 justify-center">
      <i class="fa fa-floppy-disk"></i> Guardar Canal
    </button>
  </form>
</div>


<!-- ════════════════ MODAL: EDIT ════════════════ -->
<div id="modalEdit" class="modal-backdrop">
  <form method="POST" enctype="multipart/form-data" class="modal-box" style="max-width:440px;">
    <button type="button" onclick="closeModal('modalEdit')"
      class="absolute top-4 right-4 w-9 h-9 rounded-full flex items-center justify-center text-slate-400 hover:text-white hover:bg-red-500 transition-all">
      <i class="fa fa-xmark"></i>
    </button>
    <div class="flex items-center gap-3 mb-6">
      <div class="w-10 h-10 rounded-xl flex items-center justify-center" style="background:rgba(245,158,11,.15);">
        <i class="fa fa-pen" style="color:#FCD34D;"></i>
      </div>
      <h2 class="text-white font-bold text-xl">Editar Canal</h2>
    </div>

    <input type="hidden" name="accion" value="editar">
    <input type="hidden" name="id" id="eid">

    <div class="flex flex-col gap-3">
      <div>
        <label class="block text-xs font-medium text-slate-400 mb-1.5 uppercase tracking-wider">Número de canal</label>
        <input id="enumero" name="numero" required class="field">
      </div>
      <div>
        <label class="block text-xs font-medium text-slate-400 mb-1.5 uppercase tracking-wider">Nombre del canal</label>
        <input id="enombre" name="nombre" required class="field">
      </div>

      <!-- Preview logo actual -->
      <div>
        <label class="block text-xs font-medium text-slate-400 mb-2 uppercase tracking-wider">Logo actual</label>
        <div style="display:flex; align-items:center; gap:14px;">
          <div id="elogoBox" style="width:80px;height:80px;border-radius:14px;overflow:hidden;
               background:#fff;border:2px solid rgba(124,58,237,.35);
               display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <img id="elogoPreview" src="" alt="Logo"
                 style="width:100%;height:100%;object-fit:contain;padding:5px;display:none;">
            <i id="elogoEmpty" class="fa fa-image" style="color:#94A3B8;font-size:1.6rem;"></i>
          </div>
          <div>
            <p class="text-slate-400 text-xs mb-1">Logo guardado actualmente</p>
            <p class="text-slate-600 text-xs">Sube uno nuevo abajo para reemplazarlo</p>
          </div>
        </div>
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-400 mb-1.5 uppercase tracking-wider">Nuevo logo (opcional)</label>
        <input type="file" name="logo" accept="image/*" class="field" onchange="previewNuevoLogo(this)">
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-400 mb-1.5 uppercase tracking-wider">Estado</label>
        <select id="eactivo" name="activo" class="field">
          <option value="1">Activo</option>
          <option value="0">Inactivo</option>
        </select>
      </div>
    </div>

    <button type="submit" class="btn btn-blue w-full mt-6 justify-center">
      <i class="fa fa-check"></i> Guardar Cambios
    </button>
  </form>
</div>


<!-- ════════════════ JS ════════════════ -->
<script>
/* ── Modals ── */
function openModal(id){ document.getElementById(id).classList.add("open"); }
function closeModal(id){ document.getElementById(id).classList.remove("open"); }
document.querySelectorAll(".modal-backdrop").forEach(bd=>{
  bd.addEventListener("click", e=>{ if(e.target===bd) bd.classList.remove("open"); });
});

/* ── Editar ── */
function edit(id, num, name, activo, logo) {
  document.getElementById("eid").value     = id;
  document.getElementById("enumero").value = num;
  document.getElementById("enombre").value = name;
  document.getElementById("eactivo").value = activo;

  const img   = document.getElementById("elogoPreview");
  const empty = document.getElementById("elogoEmpty");

  if (logo) {
    img.src           = "uploads/logos/" + logo;
    img.style.display = "block";
    empty.style.display = "none";
    img.onerror = ()=>{ img.style.display="none"; empty.style.display="block"; };
  } else {
    img.style.display   = "none";
    empty.style.display = "block";
  }
  openModal("modalEdit");
}

function previewNuevoLogo(input) {
  if (!input.files || !input.files[0]) return;
  const reader = new FileReader();
  reader.onload = e => {
    const img = document.getElementById("elogoPreview");
    img.src           = e.target.result;
    img.style.display = "block";
    document.getElementById("elogoEmpty").style.display = "none";
  };
  reader.readAsDataURL(input.files[0]);
}

/* ── Buscador en tiempo real ── */
const buscador = document.getElementById("buscador");
let timer = null;
buscador.addEventListener("input", function(){
  clearTimeout(timer);
  const q = this.value.trim();

  if (q === "") {
    // Restablecer filas visibles y paginación
    document.querySelectorAll("#tablaBody .trow").forEach(r=>r.style.display="");
    document.getElementById("contadorInfo").textContent = "<?= count($canales) ?> canales en total";
    const pag = document.getElementById("paginacion");
    if(pag) pag.style.display = "";
    return;
  }

  timer = setTimeout(()=>{
    fetch("buscar_canales.php?q="+encodeURIComponent(q))
      .then(r=>r.json())
      .then(data=>{
        renderCanales(data);
        document.getElementById("contadorInfo").textContent =
          data.length+" resultado"+(data.length!=1?"s":"")+" para «"+q+"»";
        const pag = document.getElementById("paginacion");
        if(pag) pag.style.display = "none";
      })
      .catch(()=>{
        /* Fallback: filtrar las filas ya renderizadas */
        const ql = q.toLowerCase();
        let vis = 0;
        document.querySelectorAll("#tablaBody .trow").forEach(r=>{
          const match = r.dataset.nombre.includes(ql)||r.dataset.numero.includes(ql);
          r.style.display = match?"":"none";
          if(match) vis++;
        });
        document.getElementById("contadorInfo").textContent = vis+" resultado"+(vis!=1?"s":"");
        const pag = document.getElementById("paginacion");
        if(pag) pag.style.display = "none";
      });
  }, 250);
});

function renderCanales(canales) {
  const tbody = document.getElementById("tablaBody");
  if (!canales.length) {
    tbody.innerHTML = `<tr><td colspan="5" class="px-6 py-12 text-center text-slate-500">
      <i class="fa fa-search text-2xl mb-3 block" style="color:#334155;"></i>
      No se encontraron canales</td></tr>`;
    return;
  }
  tbody.innerHTML = canales.map(c=>{
    const logo = c.logo
      ? `<div class="logo-cell"><img src="uploads/logos/${c.logo}" alt="${c.nombre}"
              onerror="this.parentElement.outerHTML='<div class=\\'logo-cell-empty\\'><i class=\\'fa fa-image\\'></i></div>'"></div>`
      : `<div class="logo-cell-empty"><i class="fa fa-image"></i></div>`;
    const badge = c.activo==1
      ? `<span class="badge-active"><i class="fa fa-circle text-xs mr-1"></i>Activo</span>`
      : `<span class="badge-inactive"><i class="fa fa-circle text-xs mr-1"></i>Inactivo</span>`;
    const logoEsc = (c.logo||"").replace(/'/g,"\\'");
    const numEsc  = String(c.numero).replace(/'/g,"\\'");
    const nomEsc  = String(c.nombre).replace(/'/g,"\\'");
    return `
    <tr class="trow" data-nombre="${c.nombre.toLowerCase()}" data-numero="${c.numero}"
        style="border-top:1px solid rgba(30,41,59,.9);">
      <td class="px-6 py-3">${logo}</td>
      <td class="px-4 py-3"><span class="text-white font-bold text-lg">${c.numero}</span></td>
      <td class="px-4 py-3"><span class="text-slate-200 font-medium">${c.nombre}</span></td>
      <td class="px-4 py-3">${badge}</td>
      <td class="px-4 py-3">
        <div class="flex gap-2 justify-center">
          <button class="btn btn-amber btn-sm"
            onclick="edit('${c.id}','${numEsc}','${nomEsc}','${c.activo}','${logoEsc}')">
            <i class="fa fa-pen text-xs"></i> Editar
          </button>
          <form method="POST" onsubmit="return confirm('¿Eliminar este canal?')">
            <input type="hidden" name="accion" value="eliminar">
            <input type="hidden" name="id" value="${c.id}">
            <button type="submit" class="btn btn-red btn-sm"><i class="fa fa-trash text-xs"></i></button>
          </form>
        </div>
      </td>
    </tr>`;
  }).join("");
}


/* ── Descargar cartilla PNG ── */
/* Todas las imágenes ya vienen en base64 desde PHP → sin CORS, sin proxy */
function downloadCartilla() {
  const btn  = event.target.closest("button");
  const orig = btn.innerHTML;
  btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Generando…';
  btn.disabled  = true;

  html2canvas(document.getElementById("cartilla-wrapper"), {
    scale          : 2,
    useCORS        : false,
    allowTaint     : true,
    backgroundColor: null,
    logging        : false,
    imageTimeout   : 0
  })
  .then(canvas => {
    const a    = document.createElement("a");
    a.download = "cartilla-tv.png";
    a.href     = canvas.toDataURL("image/png");
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    btn.innerHTML = orig;
    btn.disabled  = false;
  })
  .catch(err => {
    console.error(err);
    alert("Error al generar la imagen.");
    btn.innerHTML = orig;
    btn.disabled  = false;
  });
}
</script>

</body>
</html>