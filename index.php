<?php
require_once __DIR__ . '/config/db.php';

$cafes = [];
$dbError = '';

try {
    $sql = "
        SELECT
            c.id,
            c.name,
            c.area,
            c.address,
            c.hours,
            c.image,
            GROUP_CONCAT(DISTINCT a.name ORDER BY a.id SEPARATOR ',') AS amenities_str
        FROM cafes c
        LEFT JOIN cafe_amenities ca ON ca.cafe_id = c.id
        LEFT JOIN amenities a ON a.id = ca.amenity_id
        GROUP BY c.id
        ORDER BY c.id ASC
    ";
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll();

    foreach ($rows as $row) {
        $imgRaw = trim((string)($row['image'] ?? ''));
        if ($imgRaw === '') {
            $imgPath = 'assets/images/highlands.jpg';
        } elseif (strpos($imgRaw, 'assets/') === 0 || strpos($imgRaw, 'http://') === 0 || strpos($imgRaw, 'https://') === 0) {
            $imgPath = $imgRaw;
        } else {
            $imgPath = 'assets/images/' . $imgRaw;
        }

        $amenitiesList = [];
        if (!empty($row['amenities_str'])) {
            $amenitiesList = array_values(array_filter(array_map('trim', explode(',', $row['amenities_str']))));
        }

        $cafes[] = [
            'id'        => (int)$row['id'],
            'name'      => (string)$row['name'],
            'area'      => (string)$row['area'],
            'address'   => (string)$row['address'],
            'hours'     => (string)$row['hours'],
            'image'     => $imgPath,
            'amenities' => $amenitiesList,
        ];
    }
} catch (PDOException $e) {
    $dbError = 'Không thể tải dữ liệu quán từ cơ sở dữ liệu: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Coffee Study Trà Vinh — Tìm quán cà phê học tập cho sinh viên</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    :root {
      --coffee-dark: #3E2723;
      --coffee-mid: #5D4037;
      --coffee-accent: #C67D3B;
      --coffee-bg: #FAF7F2;
    }
    body {
      background-color: var(--coffee-bg);
      color: #2C211E;
    }
    .navbar-coffee {
      background-color: var(--coffee-dark);
    }
    .hero-coffee {
      background: linear-gradient(135deg, #4E342E 0%, #3E2723 100%);
      color: #FFFDF9;
    }
    .btn-coffee {
      background-color: var(--coffee-accent);
      border-color: var(--coffee-accent);
      color: #fff;
    }
    .btn-coffee:hover {
      background-color: #B06B2C;
      border-color: #B06B2C;
      color: #fff;
    }
    .cafe-card {
      border: 1px solid #ECE3D8;
      border-radius: 14px;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .cafe-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 0.5rem 1.25rem rgba(62, 39, 35, 0.12) !important;
    }
    .filter-card {
      background-color: #F3E8DC;
      border: 1px solid #E2D0BC;
      border-radius: 14px;
    }
    .filter-card .form-check-input:checked {
      background-color: var(--coffee-accent);
      border-color: var(--coffee-accent);
    }
    .cafe-img {
      height: 175px;
      object-fit: cover;
      width: 100%;
    }
    .badge-area {
      background-color: #EFE4D6;
      color: var(--coffee-dark);
      font-weight: 600;
    }
    .badge-amenity {
      background-color: #FFF9F2;
      color: var(--coffee-mid);
      border: 1px solid #E3D3C1;
    }
    .badge-count-wood {
      background-color: #EFE4D6;
      color: #3E2723;
      border: 1px solid #DFCEBA;
      font-weight: 600;
    }
  </style>
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark navbar-coffee shadow-sm">
    <div class="container">
      <a class="navbar-brand fw-bold" href="index.php">Coffee Study Trà Vinh</a>
      <div class="navbar-nav ms-auto align-items-center gap-2">
        <a id="navHome" class="nav-link active" href="index.php">Trang chủ</a>
        <button id="btnShowFavs" class="nav-link btn btn-link text-decoration-none p-0" type="button">
          Yêu thích (<span id="favCount">0</span>)
        </button>
        <a class="nav-link" href="admin/index.php">Quản trị</a>
      </div>
    </div>
  </nav>

  <header class="hero-coffee py-4 mb-4">
    <div class="container">
      <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
          <h1 class="h3 fw-bold mb-1">Tìm quán cà phê học tập tại Trà Vinh</h1>
          <p class="mb-0 opacity-75">Gợi ý không gian tự học và học nhóm phù hợp cho sinh viên.</p>
        </div>
        <span id="resultCount" class="badge badge-count-wood px-3 py-2"><?= count($cafes) ?> quán</span>
      </div>
      <div class="row g-2">
        <div class="col-md-8">
          <input id="searchInput" type="text" class="form-control form-control-lg" placeholder="Tìm theo tên quán hoặc địa chỉ (VD: Điện Biên Phủ, Mậu Thân, Hòa Thuận)..." />
        </div>
        <div class="col-md-4">
          <select id="areaFilter" class="form-select form-select-lg">
            <option value="">Tất cả khu vực Trà Vinh</option>
            <option value="Phường 1">Phường 1</option>
            <option value="Phường 3">Phường 3</option>
            <option value="Phường 4">Phường 4</option>
            <option value="Phường 5">Phường 5</option>
            <option value="Phường 6">Phường 6</option>
            <option value="Phường 7">Phường 7</option>
            <option value="Phường 9">Phường 9</option>
            <option value="Hòa Thuận">Hòa Thuận</option>
            <option value="Trần Phú / Phố Ẩm Thực">Trần Phú / Phố Ẩm Thực</option>
          </select>
        </div>
      </div>
    </div>
  </header>

  <main class="container pb-5">
    <?php if ($dbError !== ''): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="row g-4">
      <aside class="col-lg-3">
        <div class="card filter-card shadow-sm sticky-lg-top" style="top: 1rem;">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h2 class="h6 fw-bold mb-0">Tiêu chí học tập</h2>
              <button id="resetFilter" type="button" class="btn btn-link btn-sm text-decoration-none p-0 text-muted">Đặt lại</button>
            </div>
            <div class="form-check mb-2">
              <input class="form-check-input amenity-filter" type="checkbox" value="Nhiều ổ cắm" id="am1" />
              <label class="form-check-label" for="am1">Nhiều ổ cắm</label>
            </div>
            <div class="form-check mb-2">
              <input class="form-check-input amenity-filter" type="checkbox" value="Wi-Fi mạnh" id="am2" />
              <label class="form-check-label" for="am2">Wi-Fi mạnh</label>
            </div>
            <div class="form-check mb-2">
              <input class="form-check-input amenity-filter" type="checkbox" value="Máy lạnh" id="am3" />
              <label class="form-check-label" for="am3">Máy lạnh / Yên tĩnh</label>
            </div>
            <div class="form-check">
              <input class="form-check-input amenity-filter" type="checkbox" value="Học nhóm" id="am4" />
              <label class="form-check-label" for="am4">Phù hợp học nhóm</label>
            </div>
          </div>
        </div>
      </aside>
      <section class="col-lg-9">
        <div id="cafeList" class="row g-3"></div>
      </section>
    </div>
  </main>

  <div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 shadow">
        <div class="modal-header" style="background-color: var(--coffee-dark); color: #fff;">
          <h5 id="modalTitle" class="modal-title fw-bold">Tên quán</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <img id="modalImage" src="" alt="" class="img-fluid rounded mb-3 w-100" style="max-height: 260px; object-fit: cover;" />
          <p class="mb-2"><strong>Địa chỉ:</strong> <span id="modalAddress"></span></p>
          <p class="mb-2"><strong>Khu vực:</strong> <span id="modalArea"></span></p>
          <p class="mb-3"><strong>Giờ mở cửa:</strong> <span id="modalHours"></span></p>
          <div id="modalAmenities" class="d-flex flex-wrap gap-1"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const cafes = <?= json_encode($cafes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    const cafeListEl = document.getElementById("cafeList");
    const searchInputEl = document.getElementById("searchInput");
    const areaFilterEl = document.getElementById("areaFilter");
    const amenityCheckboxes = document.querySelectorAll(".amenity-filter");
    const resetFilterBtn = document.getElementById("resetFilter");
    const resultCountEl = document.getElementById("resultCount");
    const favCountEl = document.getElementById("favCount");
    const btnShowFavs = document.getElementById("btnShowFavs");
    const navHome = document.getElementById("navHome");

    let favorites = JSON.parse(localStorage.getItem("tv_fav_cafes") || "[]");
    let onlyFavorites = false;
    const detailModal = new bootstrap.Modal(document.getElementById("detailModal"));

    function syncNavActive() {
      if (!navHome || !btnShowFavs) return;
      if (onlyFavorites) {
        navHome.classList.remove("active");
        btnShowFavs.classList.add("active");
      } else {
        btnShowFavs.classList.remove("active");
        navHome.classList.add("active");
      }
    }

    function escapeHtml(str) {
      return String(str ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
    }

    function updateFavCount() {
      favCountEl.textContent = favorites.length;
    }

    function toggleFavorite(id) {
      favorites = favorites.includes(id) ? favorites.filter(item => item !== id) : [...favorites, id];
      localStorage.setItem("tv_fav_cafes", JSON.stringify(favorites));
      updateFavCount();
      renderCafes();
    }

    function openDetail(id) {
      const cafe = cafes.find(c => c.id === id);
      if (!cafe) return;
      document.getElementById("modalTitle").textContent = cafe.name;
      const modalImg = document.getElementById("modalImage");
      modalImg.src = cafe.image;
      modalImg.alt = cafe.name;
      modalImg.onerror = () => {
        modalImg.src = "https://placehold.co/800x400/4E342E/FFFDF9?text=" + encodeURIComponent(cafe.name);
      };
      document.getElementById("modalAddress").textContent = cafe.address;
      document.getElementById("modalArea").textContent = cafe.area;
      document.getElementById("modalHours").textContent = cafe.hours;
      document.getElementById("modalAmenities").innerHTML = cafe.amenities
        .map(am => `<span class="badge rounded-pill badge-amenity px-3 py-2">${escapeHtml(am)}</span>`)
        .join("");
      detailModal.show();
    }

    function renderCafes() {
      const keyword = searchInputEl.value.trim().toLowerCase();
      const selectedArea = areaFilterEl.value;
      const selectedAmenities = Array.from(amenityCheckboxes).filter(cb => cb.checked).map(cb => cb.value);

      const filtered = cafes.filter(cafe => {
        const matchKeyword =
          !keyword ||
          cafe.name.toLowerCase().includes(keyword) ||
          cafe.address.toLowerCase().includes(keyword) ||
          cafe.area.toLowerCase().includes(keyword);
        const matchArea = !selectedArea || cafe.area === selectedArea;
        const matchAmenities = selectedAmenities.every(am => cafe.amenities.includes(am));
        const matchFav = !onlyFavorites || favorites.includes(cafe.id);
        return matchKeyword && matchArea && matchAmenities && matchFav;
      });

      resultCountEl.textContent = `${filtered.length} quán`;

      if (filtered.length === 0) {
        cafeListEl.innerHTML = `<div class="col-12"><div class="alert alert-warning mb-0">Không tìm thấy quán cà phê phù hợp với điều kiện lọc hiện tại.</div></div>`;
        return;
      }

      cafeListEl.innerHTML = filtered
        .map(cafe => {
          const isFav = favorites.includes(cafe.id);
          const fallbackImg = "https://placehold.co/600x360/4E342E/FFFDF9?text=" + encodeURIComponent(cafe.name);
          return `
            <div class="col-md-6">
              <div class="card cafe-card h-100 shadow-sm overflow-hidden bg-white">
                <img src="${escapeHtml(cafe.image)}" alt="${escapeHtml(cafe.name)}" class="cafe-img" onerror="this.onerror=null;this.src='${fallbackImg}';" />
                <div class="card-body d-flex flex-column">
                  <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                    <h3 class="h6 fw-bold mb-0">${escapeHtml(cafe.name)}</h3>
                    <span class="badge badge-area">${escapeHtml(cafe.area)}</span>
                  </div>
                  <p class="small text-muted mb-1">${escapeHtml(cafe.address)}</p>
                  <p class="small mb-3"><strong>Mở cửa:</strong> ${escapeHtml(cafe.hours)}</p>
                  <div class="d-flex flex-wrap gap-1 mb-3">
                    ${cafe.amenities.map(am => `<span class="badge rounded-pill badge-amenity">${escapeHtml(am)}</span>`).join("")}
                  </div>
                  <div class="mt-auto d-flex justify-content-between align-items-center gap-2 pt-2 border-top">
                    <a href="detail.php?id=${cafe.id}" class="btn btn-sm btn-coffee">Xem chi tiết</a>
                    <button type="button" class="btn btn-sm ${isFav ? "btn-danger" : "btn-outline-secondary"}" onclick="toggleFavorite(${cafe.id})">
                      ${isFav ? "♥ Đã lưu" : "♡ Lưu quán"}
                    </button>
                  </div>
                </div>
              </div>
            </div>`;
        })
        .join("");
    }

    searchInputEl.addEventListener("input", renderCafes);
    areaFilterEl.addEventListener("change", renderCafes);
    amenityCheckboxes.forEach(cb => cb.addEventListener("change", renderCafes));
    resetFilterBtn.addEventListener("click", () => {
      searchInputEl.value = "";
      areaFilterEl.value = "";
      amenityCheckboxes.forEach(cb => (cb.checked = false));
      onlyFavorites = false;
      syncNavActive();
      renderCafes();
    });
    btnShowFavs.addEventListener("click", () => {
      onlyFavorites = !onlyFavorites;
      syncNavActive();
      renderCafes();
    });

    syncNavActive();
    updateFavCount();
    renderCafes();
  </script>
</body>
</html>