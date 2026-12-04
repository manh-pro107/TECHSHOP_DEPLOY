<template>
  <main class="search-page">
    <div class="ambient ambient-blue"></div>
    <div class="ambient ambient-red"></div>

    <section class="search-shell">

      <!-- HEADER -->
      <header class="results-header">
        <div class="heading-copy">
          <span class="eyebrow">
            <span class="eyebrow-dot"></span>
            TECHSHOP / PRODUCT DISCOVERY
          </span>

          <h1>
            {{ keyword ? 'Kết quả tìm kiếm' : 'Khám phá sản phẩm' }}<span>.</span>
          </h1>

          <p>
            {{ keyword
              ? 'Các sản phẩm phù hợp với nhu cầu tìm kiếm của bạn.'
              : 'Khám phá thiết bị và linh kiện công nghệ tại TECHSHOP.'
            }}
          </p>

          <div v-if="keyword" class="active-query">
            <span class="query-label">Từ khóa</span>
            <strong>{{ keyword }}</strong>
            <button type="button" @click="clearSearch">
              <i class="fa-solid fa-xmark"></i>
            </button>
          </div>
        </div>

        <div class="results-controls">
          <div class="result-count">
            <span class="count-icon">
              <i class="fa-solid fa-cube"></i>
            </span>
            <span>
              <strong>{{ filteredProducts.length }}</strong>
              <small>sản phẩm</small>
            </span>
          </div>

          <label class="sort-control">
            <span>Sắp xếp sản phẩm</span>
            <select v-model="sortBy">
              <option value="default">Mặc định</option>
              <option value="price-asc">Giá thấp đến cao</option>
              <option value="price-desc">Giá cao đến thấp</option>
              <option value="name">Tên A – Z</option>
            </select>
            <i class="fa-solid fa-chevron-down"></i>
          </label>
        </div>
      </header>

      <!-- LOADING -->
      <section
        v-if="loading"
        class="product-grid"
        aria-label="Đang tải sản phẩm"
      >
        <article
          v-for="n in 8"
          :key="n"
          class="product-card skeleton-card"
        >
          <div class="skeleton-image"></div>
          <div class="skeleton-content">
            <span class="skeleton-line short"></span>
            <span class="skeleton-line"></span>
            <span class="skeleton-line medium"></span>
            <span class="skeleton-line price"></span>
            <span class="skeleton-button"></span>
          </div>
        </article>
      </section>

      <!-- API ERROR -->
      <section v-else-if="error" class="state-panel">
        <div class="state-icon error-icon">
          <i class="fa-solid fa-triangle-exclamation"></i>
        </div>

        <h2>Chưa thể tải sản phẩm</h2>
        <p>{{ error }}</p>

        <button
          class="state-action"
          type="button"
          @click="loadProducts"
        >
          <i class="fa-solid fa-rotate-right"></i>
          Thử tải lại
        </button>
      </section>

      <!-- KHU VỰC TÌM KIẾM VÀ BỘ LỌC -->
      <section v-else class="results-section">

        <!-- FILTER PANEL -->
        <div class="filter-panel">

          <div class="filter-panel-header">
            <div class="filter-heading">
              <div class="filter-heading-icon">
                <i class="fa-solid fa-sliders"></i>
              </div>

              <div>
                <span class="filter-eyebrow">
                  SMART PRODUCT FILTER
                </span>
                <h2>Tìm sản phẩm phù hợp</h2>
                <p>Lọc nhanh theo danh mục, thương hiệu và ngân sách.</p>
              </div>
            </div>

            <button
              v-if="hasActiveFilters"
              type="button"
              class="filter-reset"
              @click="resetFilters"
            >
              <i class="fa-solid fa-rotate-left"></i>
              Đặt lại bộ lọc
            </button>
          </div>

          <!-- DANH MỤC -->
          <div class="category-filter">
            <div class="filter-section-title">
              <i class="fa-solid fa-layer-group"></i>
              <span>Loại sản phẩm</span>
              <small>Chọn danh mục bạn quan tâm</small>
            </div>

            <div class="category-chips">
              <button
                type="button"
                class="category-chip"
                :class="{ active: selectedCategory === '' }"
                @click="selectedCategory = ''"
              >
                <i class="fa-solid fa-border-all"></i>
                <span>Tất cả</span>
                <small>{{ activeProductCount }}</small>
              </button>

              <button
                v-for="category in categoryOptions"
                :key="category.value"
                type="button"
                class="category-chip"
                :class="{
                  active: selectedCategory === category.value
                }"
                @click="selectedCategory = category.value"
              >
                <i
                  :class="categoryIcon(category.label)"
                ></i>
                <span>{{ category.label }}</span>
                <small>{{ category.count }}</small>
              </button>
            </div>

            <p
              v-if="!categoryOptions.length && !loadingCategories"
              class="filter-empty-hint"
            >
              Chưa có danh mục sản phẩm để hiển thị.
            </p>
          </div>

          <div class="filter-divider"></div>

          <!-- CÁC BỘ LỌC CHI TIẾT -->
          <div class="filter-controls-grid">

            <!-- THƯƠNG HIỆU -->
            <div class="filter-field">
              <label for="filter-brand">
                <i class="fa-solid fa-award"></i>
                Thương hiệu
              </label>

              <div class="filter-input-wrap">
                <select
                  id="filter-brand"
                  v-model="selectedBrand"
                  :disabled="!brandOptions.length"
                >
                  <option value="">Tất cả thương hiệu</option>

                  <option
                    v-for="brand in brandOptions"
                    :key="brand"
                    :value="brand"
                  >
                    {{ brand }}
                  </option>
                </select>

                <i class="fa-solid fa-chevron-down select-arrow"></i>
              </div>

              <small>
                {{
                  selectedCategory
                    ? 'Thương hiệu thuộc danh mục đã chọn'
                    : 'Chọn danh mục để lọc hãng nhanh hơn'
                }}
              </small>
            </div>

            <!-- GIÁ TỪ -->
            <div class="filter-field">
              <label for="filter-price-min">
                <i class="fa-solid fa-money-bill-wave"></i>
                Giá thấp nhất
              </label>

              <div class="filter-input-wrap">
                <input
                  id="filter-price-min"
                  v-model.number="priceMin"
                  type="number"
                  min="0"
                  placeholder="Không giới hạn"
                  @input="pricePreset = ''"
                />
                <span class="input-suffix">đ</span>
              </div>

              <small>Nhập mức giá tối thiểu</small>
            </div>

            <!-- GIÁ ĐẾN -->
            <div class="filter-field">
              <label for="filter-price-max">
                <i class="fa-solid fa-wallet"></i>
                Giá cao nhất
              </label>

              <div class="filter-input-wrap">
                <input
                  id="filter-price-max"
                  v-model.number="priceMax"
                  type="number"
                  min="0"
                  placeholder="Không giới hạn"
                  @input="pricePreset = ''"
                />
                <span class="input-suffix">đ</span>
              </div>

              <small>Nhập mức giá tối đa</small>
            </div>

            <!-- TÌNH TRẠNG -->
            <div class="filter-field">
              <label for="filter-stock">
                <i class="fa-solid fa-boxes-stacked"></i>
                Tình trạng
              </label>

              <div class="filter-input-wrap">
                <select
                  id="filter-stock"
                  v-model="stockFilter"
                >
                  <option value="all">Tất cả sản phẩm</option>
                  <option value="in-stock">Còn hàng</option>
                  <option value="out-of-stock">Hết hàng</option>
                </select>
                <i class="fa-solid fa-chevron-down select-arrow"></i>
              </div>

              <small>Lọc theo số lượng tồn kho</small>
            </div>

          </div>

          <!-- KHOẢNG GIÁ NHANH -->
          <div class="price-preset-section">
            <span class="preset-title">
              <i class="fa-solid fa-bolt"></i>
              Khoảng giá phổ biến
            </span>

            <div class="price-presets">
              <button
                type="button"
                :class="{ active: pricePreset === 'under5' }"
                @click="setPricePreset('under5')"
              >
                Dưới 5 triệu
              </button>

              <button
                type="button"
                :class="{ active: pricePreset === '5to10' }"
                @click="setPricePreset('5to10')"
              >
                5 – 10 triệu
              </button>

              <button
                type="button"
                :class="{ active: pricePreset === '10to20' }"
                @click="setPricePreset('10to20')"
              >
                10 – 20 triệu
              </button>

              <button
                type="button"
                :class="{ active: pricePreset === '20to30' }"
                @click="setPricePreset('20to30')"
              >
                20 – 30 triệu
              </button>

              <button
                type="button"
                :class="{ active: pricePreset === 'over30' }"
                @click="setPricePreset('over30')"
              >
                Trên 30 triệu
              </button>
            </div>
          </div>

          <!-- FOOTER FILTER -->
          <div class="filter-panel-footer">
            <div class="filter-result-info">
              <span class="filter-result-icon">
                <i class="fa-solid fa-check"></i>
              </span>
              <span>
                Đang tìm thấy
                <strong>{{ filteredProducts.length }}</strong>
                sản phẩm phù hợp
              </span>
            </div>

            <button
              v-if="hasActiveFilters"
              type="button"
              class="clear-filter-btn"
              @click="resetFilters"
            >
              Xóa tất cả bộ lọc
              <i class="fa-solid fa-xmark"></i>
            </button>
          </div>
        </div>

        <!-- HEADING KẾT QUẢ -->
        <div class="section-caption">
          <span>
            {{ keyword ? 'KẾT QUẢ TÌM KIẾM' : 'TẤT CẢ SẢN PHẨM' }}
          </span>
          <span class="caption-line"></span>
          <span>TECHSHOP COLLECTION</span>
        </div>

        <!-- DANH SÁCH SẢN PHẨM -->
        <div
          v-if="filteredProducts.length"
          class="product-grid"
        >
          <article
            v-for="item in filteredProducts"
            :key="item.MaSP"
            class="product-card"
          >
            <button
              type="button"
              class="product-visual"
              :aria-label="`Xem ${productName(item)}`"
              @click="openProduct(item)"
            >
              <div class="visual-frame">
                <img
                  v-if="
                    productImage(item) &&
                    !brokenImages.includes(String(item.MaSP))
                  "
                  :src="imageUrl(productImage(item))"
                  :alt="productName(item)"
                  loading="lazy"
                  @error="markImageBroken(item.MaSP)"
                />

                <div v-else class="image-placeholder">
                  <i class="fa-solid fa-box-open"></i>
                  <span>Chưa có hình ảnh</span>
                </div>
              </div>

              <span class="product-id">#{{ item.MaSP }}</span>

              <span class="visual-action">
                <i class="fa-solid fa-arrow-up-right-from-square"></i>
              </span>
            </button>

            <div class="product-content">
              <div class="product-overline">
                <span class="category-label">
                  {{ productCategory(item) }}
                </span>

                <span
                  class="selling-label"
                  :class="{ 'out-of-stock': productStock(item) <= 0 }"
                >
                  <span></span>
                  {{ productStock(item) > 0 ? 'Còn hàng' : 'Hết hàng' }}
                </span>
              </div>

              <h2
                class="product-name"
                :title="productName(item)"
              >
                {{ productName(item) }}
              </h2>

              <p
                v-if="item.ThuongHieu"
                class="product-brand"
              >
                <i class="fa-solid fa-award"></i>
                {{ item.ThuongHieu }}
              </p>

              <p
                v-if="productDescription(item)"
                class="product-description"
              >
                {{ productDescription(item) }}
              </p>

              <p
                v-else
                class="product-description description-placeholder"
              >
                Thông tin chi tiết sản phẩm
              </p>

              <div class="product-divider"></div>

              <div class="product-bottom">
                <div class="price-block">
                  <span>GIÁ BÁN</span>
                  <strong>{{ formatMoney(item.GiaBan) }}</strong>
                </div>

                <span class="shop-mark">
                  TECH<span>SHOP</span>
                </span>
              </div>

              <button
                type="button"
                class="product-button"
                @click="openProduct(item)"
              >
                <span>Xem sản phẩm</span>
                <i class="fa-solid fa-arrow-right"></i>
              </button>
            </div>
          </article>
        </div>

        <!-- KHÔNG CÓ KẾT QUẢ -->
        <div v-else class="filter-no-results">
          <div class="no-result-icon">
            <i class="fa-solid fa-magnifying-glass"></i>
          </div>

          <h2>Không tìm thấy sản phẩm phù hợp</h2>
          <p>
            Hãy thử thay đổi danh mục, thương hiệu hoặc khoảng giá.
          </p>

          <button
            type="button"
            class="state-action"
            @click="resetFilters"
          >
            <i class="fa-solid fa-rotate-left"></i>
            Xóa bộ lọc và xem lại
          </button>
        </div>

      </section>

      <footer class="search-footer">
        <span class="footer-brand">TECHSHOP<span>.</span></span>
        <span>Thiết bị phù hợp · Lựa chọn rõ ràng</span>
      </footer>

    </section>
  </main>
</template>
<script>
import { API, storageUrl } from "../../../config/api.js";
import axios from "axios";

const SEARCH_ALIASES = [
  ["laptop", "notebook", "may tinh xach tay"],
  ["pc", "desktop", "may tinh de ban", "may tinh ban", "may bo"],
  ["gaming", "choi game", "game thu"],
  ["monitor", "man hinh", "display"],
  ["keyboard", "ban phim"],
  ["mouse", "chuot"],
  ["headset", "headphone", "tai nghe"],
  ["gpu", "vga", "card man hinh", "card do hoa"],
  ["storage", "ssd", "hdd", "o cung"],
  ["ram", "bo nho"],
  ["psu", "nguon may tinh"],
  ["mainboard", "bo mach chu"],
  ["cpu", "bo vi xu ly", "vi xu ly"],
  ["case", "vo case", "vo may tinh"],
  ["cooler", "tan nhiet", "quat tan nhiet"]
];

const PHRASE_REPLACEMENTS = [
  [/may tinh xach tay/g, "laptop"],
  [/may tinh de ban/g, "pc"],
  [/may tinh ban/g, "pc"],
  [/may bo/g, "pc"],
  [/choi game/g, "gaming"],
  [/game thu/g, "gaming"],
  [/card man hinh/g, "gpu"],
  [/card do hoa/g, "gpu"],
  [/bo vi xu ly/g, "cpu"],
  [/vi xu ly/g, "cpu"],
  [/man hinh/g, "monitor"],
  [/ban phim/g, "keyboard"],
  [/tai nghe/g, "headset"],
  [/o cung/g, "storage"],
  [/bo nho/g, "ram"],
  [/vo may tinh/g, "case"],
  [/tan nhiet/g, "cooler"]
];

export default {
  name: "TimKiemSanPham",

  data() {
    return {
      keyword: "",

      products: [],
      categories: [],

      loading: false,
      loadingCategories: false,
      error: "",

      brokenImages: [],

      // Bộ lọc
      selectedCategory: "",
      selectedBrand: "",

      priceMin: "",
      priceMax: "",
      pricePreset: "",

      stockFilter: "all",

      // Sắp xếp
      sortBy: "default"
    };
  },

  computed: {
    // Tổng sản phẩm đang kinh doanh
    activeProductCount() {
      return this.products.filter(
        item => item.TrangThaiSP !== "NgungBan"
      ).length;
    },

    // Danh sách danh mục:
    // Giá trị lọc = MaDM
    // Tên hiển thị = TenDM
    categoryOptions() {
      const countMap = new Map();

      this.products
        .filter(item => item.TrangThaiSP !== "NgungBan")
        .forEach(item => {
          const maDM = this.productCategoryId(item);

          if (!maDM) return;

          countMap.set(
            maDM,
            (countMap.get(maDM) || 0) + 1
          );
        });

      return this.categories
        .map(dm => {
          const value = String(dm.MaDM);

          return {
            value,
            label: dm.TenDM,
            count: countMap.get(value) || 0
          };
        })
        .filter(dm => dm.count > 0);
    },

    // Danh sách thương hiệu thay đổi theo danh mục
    brandOptions() {
      const list = this.products.filter(item => {
        const dangKinhDoanh =
          item.TrangThaiSP !== "NgungBan";

        const dungDanhMuc =
          !this.selectedCategory ||
          this.productCategoryId(item) === this.selectedCategory;

        return dangKinhDoanh && dungDanhMuc;
      });

      const brands = new Map();

      list.forEach(item => {
        const brand = String(item.ThuongHieu || "").trim();

        if (!brand) return;

        const key = brand.toLowerCase();

        if (!brands.has(key)) {
          brands.set(key, brand);
        }
      });

      return [...brands.values()].sort(
        (a, b) => a.localeCompare(b, "vi")
      );
    },

    // Bộ lọc tổng hợp
    filteredProducts() {
      let result = this.products.filter(
        item => item.TrangThaiSP !== "NgungBan"
      );

      // 1. Từ khóa tìm kiếm
      if (this.keyword.trim()) {
        result = result.filter(item =>
          this.matchesKeyword(item, this.keyword)
        );
      }

      // 2. Lọc danh mục theo MaDM
      if (this.selectedCategory) {
        result = result.filter(
          item =>
            this.productCategoryId(item) === this.selectedCategory
        );
      }

      // 3. Lọc thương hiệu
      if (this.selectedBrand) {
        result = result.filter(
          item =>
            String(item.ThuongHieu || "").trim().toLowerCase() ===
            this.selectedBrand.toLowerCase()
        );
      }

      // 4. Lọc giá thấp nhất
      if (
        this.priceMin !== "" &&
        this.priceMin !== null &&
        Number.isFinite(Number(this.priceMin))
      ) {
        result = result.filter(
          item => Number(item.GiaBan || 0) >= Number(this.priceMin)
        );
      }

      // 5. Lọc giá cao nhất
      if (
        this.priceMax !== "" &&
        this.priceMax !== null &&
        Number.isFinite(Number(this.priceMax))
      ) {
        result = result.filter(
          item => Number(item.GiaBan || 0) <= Number(this.priceMax)
        );
      }

      // 6. Lọc tình trạng tồn kho
      if (this.stockFilter === "in-stock") {
        result = result.filter(
          item => this.productStock(item) > 0
        );
      } else if (this.stockFilter === "out-of-stock") {
        result = result.filter(
          item => this.productStock(item) <= 0
        );
      }

      // 7. Sắp xếp
      result = [...result];

      if (this.sortBy === "price-asc") {
        result.sort(
          (a, b) => Number(a.GiaBan || 0) - Number(b.GiaBan || 0)
        );
      } else if (this.sortBy === "price-desc") {
        result.sort(
          (a, b) => Number(b.GiaBan || 0) - Number(a.GiaBan || 0)
        );
      } else if (this.sortBy === "name") {
        result.sort(
          (a, b) =>
            this.productName(a).localeCompare(
              this.productName(b),
              "vi"
            )
        );
      }

      return result;
    },

    // Có đang sử dụng bộ lọc hay không
    hasActiveFilters() {
      return Boolean(
        this.selectedCategory ||
        this.selectedBrand ||
        this.priceMin !== "" ||
        this.priceMax !== "" ||
        this.stockFilter !== "all"
      );
    }
  },

  watch: {
    // Khi chọn danh mục khác thì xóa hãng đã chọn
    selectedCategory() {
      this.selectedBrand = "";
    },

    // Đồng bộ từ khóa trên thanh tìm kiếm
    "$route.query.q"(newValue) {
      this.keyword = String(newValue || "");
      this.sortBy = "default";
    }
  },

  mounted() {
    this.keyword = String(this.$route.query.q || "");

    this.loadCategories();
    this.loadProducts();
  },

  methods: {
    // Chuẩn hóa tiếng Việt để tìm kiếm
    normalizeText(value) {
      return String(value ?? "")
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .replace(/[đĐ]/g, "d")
        .toLowerCase()
        .trim();
    },

    normalizeKeyword(value) {
      let query = this.normalizeText(value);

      for (const [pattern, replacement] of PHRASE_REPLACEMENTS) {
        query = query.replace(pattern, replacement);
      }

      return query.replace(/\s+/g, " ").trim();
    },

    // Mã danh mục dùng để lọc
    productCategoryId(item) {
      const category =
        item?.danh_muc ||
        item?.danhMuc ||
        item?.loaiSanPham ||
        {};

      return String(
        item?.MaDM ??
        category?.MaDM ??
        ""
      );
    },

    // Tên danh mục dùng để hiển thị
    productCategory(item) {
      const category =
        item?.danh_muc ||
        item?.danhMuc ||
        item?.loaiSanPham ||
        {};

      const maDM = this.productCategoryId(item);

      const danhMuc = this.categories.find(
        dm => String(dm.MaDM) === maDM
      );

      return (
        danhMuc?.TenDM ||
        category?.TenDM ||
        category?.TenDanhMuc ||
        item?.TenDM ||
        "THIẾT BỊ CÔNG NGHỆ"
      );
    },

    // Icon danh mục, chỉ để trang trí giao diện
    categoryIcon(name) {
      const text = this.normalizeText(name);

      if (text.includes("laptop")) {
        return "fa-solid fa-laptop";
      }

      if (
        text.includes("pc") ||
        text.includes("may tinh bo") ||
        text.includes("may tinh de ban")
      ) {
        return "fa-solid fa-computer";
      }

      if (text.includes("man hinh")) {
        return "fa-solid fa-display";
      }

      if (text.includes("ban phim")) {
        return "fa-solid fa-keyboard";
      }

      if (text.includes("chuot")) {
        return "fa-solid fa-computer-mouse";
      }

      if (text.includes("tai nghe")) {
        return "fa-solid fa-headphones";
      }

      return "fa-solid fa-microchip";
    },

    // Số lượng tồn kho
    productStock(item) {
      return Number(
        item?.SoLuongTon ??
        item?.tonKho?.SoLuongTon ??
        item?.ton_kho?.SoLuongTon ??
        0
      );
    },

    // Nội dung để tìm kiếm
    productSearchText(item) {
      const values = [
        item?.MaSP,
        item?.TenSP,
        item?.ThuongHieu,
        item?.MaSKU,
        item?.MoTa,
        item?.MoTaNgan,
        item?.MoTaChiTiet,
        item?.Model,
        item?.TenDM,
        this.productCategory(item),
        item?.ThongSo
      ];

      return this.normalizeText(
        values
          .map(value => {
            if (value && typeof value === "object") {
              return JSON.stringify(value);
            }

            return String(value ?? "");
          })
          .join(" ")
      );
    },

    // Tìm kiếm có hỗ trợ từ đồng nghĩa
    matchesKeyword(product, rawKeyword) {
      const originalQuery = this.normalizeText(rawKeyword);

      if (!originalQuery) return true;

      if (/^\d+$/.test(originalQuery)) {
        return String(product.MaSP) === originalQuery;
      }

      const query = this.normalizeKeyword(originalQuery);
      const text = this.productSearchText(product);

      if (query === "may tinh" || query === "computer") {
        return [
          "laptop",
          "notebook",
          "pc",
          "desktop",
          "computer"
        ].some(term => text.includes(term));
      }

      const terms = query.split(" ").filter(Boolean);

      return terms.every(term => {
        const group = SEARCH_ALIASES.find(aliases =>
          aliases.some(
            alias => this.normalizeText(alias) === term
          )
        );

        if (group) {
          return group.some(alias =>
            text.includes(this.normalizeText(alias))
          );
        }

        return text.includes(term);
      });
    },

    // Lấy danh mục công khai từ Laravel
    async loadCategories() {
      this.loadingCategories = true;

      try {
        const response = await axios.get(
          `${API}/client/danh-muc/get-data`,
          { timeout: 15000 }
        );

        if (response.data?.status === false) {
          throw new Error(
            response.data.message || "Không thể tải danh mục."
          );
        }

        this.categories = Array.isArray(response.data?.data)
          ? response.data.data
          : [];

      } catch (err) {
        console.error("Lỗi tải danh mục:", err);

        this.categories = [];
      } finally {
        this.loadingCategories = false;
      }
    },

    // Lấy danh sách sản phẩm
    async loadProducts() {
      this.loading = true;
      this.error = "";

      try {
        const response = await axios.get(
          `${API}/san-pham/get-data`,
          { timeout: 15000 }
        );

        if (response.data?.status === false) {
          throw new Error(
            response.data.message ||
            "Không thể tải danh sách sản phẩm."
          );
        }

        const result = response.data?.data;
        let rows = [];

        if (Array.isArray(result)) {
          rows = result;
        } else if (Array.isArray(result?.data)) {
          rows = result.data;
        } else {
          throw new Error(
            "API không trả về danh sách sản phẩm hợp lệ."
          );
        }

        this.products = rows;
        this.brokenImages = [];

      } catch (err) {
        console.error("Lỗi tải sản phẩm:", err);

        this.error =
          err?.response?.data?.message ||
          err?.message ||
          "Không thể kết nối máy chủ sản phẩm.";

      } finally {
        this.loading = false;
      }
    },

    // Chọn nhanh khoảng giá
    setPricePreset(preset) {
      this.pricePreset = preset;

      const ranges = {
        under5: [0, 4999999],
        "5to10": [5000000, 9999999],
        "10to20": [10000000, 19999999],
        "20to30": [20000000, 30000000],
        over30: [30000001, ""]
      };

      const range = ranges[preset];

      if (range) {
        this.priceMin = range[0];
        this.priceMax = range[1];
      }
    },

    // Đặt lại các bộ lọc, giữ nguyên từ khóa tìm kiếm
    resetFilters() {
      this.selectedCategory = "";
      this.selectedBrand = "";

      this.priceMin = "";
      this.priceMax = "";
      this.pricePreset = "";

      this.stockFilter = "all";
      this.sortBy = "default";
    },

    // Xóa từ khóa tìm kiếm
    clearSearch() {
      this.keyword = "";
      this.resetFilters();

      this.$router.push({
        path: "/tim-kiem",
        query: {
          ...this.$route.query,
          q: undefined
        }
      });
    },

    productName(item) {
      return item?.TenSP || `Sản phẩm #${item?.MaSP ?? ""}`;
    },

    productImage(item) {
      return item?.HinhAnh || item?.hinh || "";
    },

    productDescription(item) {
      return (
        item?.MoTaNgan ||
        item?.MoTa ||
        item?.MoTaChiTiet ||
        ""
      );
    },

    imageUrl(path) {
      return storageUrl(path);
    },

    markImageBroken(maSP) {
      const key = String(maSP);

      if (!this.brokenImages.includes(key)) {
        this.brokenImages = [
          ...this.brokenImages,
          key
        ];
      }
    },

    formatMoney(value) {
      return (
        `${Number(value || 0).toLocaleString("vi-VN")} ₫`
      );
    },

    openProduct(item) {
      if (!item?.MaSP) {
        window.alert("Không xác định được mã sản phẩm.");
        return;
      }

      this.$router.push({
        path: "/chi-tiet-sp",
        query: {
          MaSP: String(item.MaSP)
        }
      });
    }
  }
};
</script>

<style scoped>

/* =========================================================
   TECHSHOP - BỘ LỌC SẢN PHẨM MỚI
   ========================================================= */

   .filter-panel {
  position: relative;
  width: 100%;
  margin: 0 0 30px;
  padding: 25px 27px 19px;
  overflow: hidden;
  border: 1px solid #e4eaf5;
  border-radius: 22px;
  background:
    radial-gradient(circle at 100% 0%, rgba(80, 119, 235, 0.07), transparent 34%),
    #ffffff;
  box-shadow: 0 12px 32px rgba(35, 57, 100, 0.055);
}

.filter-panel::before {
  content: "";
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  background: linear-gradient(90deg, #365ee8, #7195ff, #35b8d7);
}

.filter-panel-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 18px;
  margin-bottom: 23px;
}

.filter-heading {
  display: flex;
  align-items: center;
  gap: 14px;
  min-width: 0;
}

.filter-heading-icon {
  display: grid;
  flex: 0 0 48px;
  width: 48px;
  height: 48px;
  place-items: center;
  border-radius: 15px;
  color: #fff;
  background: linear-gradient(135deg, #4269ee, #6488ff);
  box-shadow: 0 8px 18px rgba(65, 101, 224, 0.24);
  font-size: 18px;
}

.filter-eyebrow {
  display: block;
  margin-bottom: 5px;
  color: #7187cb;
  font-size: 9px;
  font-weight: 850;
  letter-spacing: 1.5px;
}

.filter-heading h2 {
  margin: 0;
  color: #1c2942;
  font-size: 19px;
  font-weight: 850;
  letter-spacing: -0.35px;
}

.filter-heading p {
  margin: 5px 0 0;
  color: #8792a6;
  font-size: 11px;
}

.filter-reset,
.clear-filter-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  min-height: 37px;
  padding: 0 13px;
  border: 1px solid #e1e8fa;
  border-radius: 10px;
  color: #5470c2;
  background: #f5f7ff;
  font-size: 10px;
  font-weight: 800;
  cursor: pointer;
  transition: 0.2s ease;
}

.filter-reset:hover,
.clear-filter-btn:hover {
  border-color: #b9c9ff;
  color: #3158d5;
  background: #eaf0ff;
  transform: translateY(-1px);
}

/* DANH MỤC */

.category-filter {
  padding: 17px 18px;
  border: 1px solid #edf0f7;
  border-radius: 15px;
  background: #fafbfe;
}

.filter-section-title {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 13px;
}

.filter-section-title > i {
  color: #5274dc;
  font-size: 13px;
}

.filter-section-title > span {
  color: #293751;
  font-size: 12px;
  font-weight: 850;
}

.filter-section-title small {
  color: #9aa5b7;
  font-size: 10px;
}

.category-chips {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 9px;
}

.category-chip {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-height: 39px;
  padding: 0 13px;
  border: 1px solid #e4e9f3;
  border-radius: 10px;
  color: #65738d;
  background: #fff;
  font-family: inherit;
  font-size: 10.5px;
  font-weight: 750;
  cursor: pointer;
  transition: 0.2s ease;
}

.category-chip > i {
  color: #8b9bc1;
  font-size: 12px;
}

.category-chip small {
  display: grid;
  min-width: 20px;
  height: 20px;
  padding: 0 5px;
  place-items: center;
  border-radius: 6px;
  color: #8391ad;
  background: #f0f3fa;
  font-size: 9px;
}

.category-chip:hover {
  border-color: #b9c9fa;
  color: #345dd8;
  background: #f6f8ff;
  transform: translateY(-2px);
}

.category-chip.active {
  border-color: #5275ed;
  color: #fff;
  background: linear-gradient(120deg, #4268e8, #6384f4);
  box-shadow: 0 6px 14px rgba(66, 104, 232, 0.19);
}

.category-chip.active > i {
  color: #fff;
}

.category-chip.active small {
  color: #fff;
  background: rgba(255, 255, 255, 0.2);
}

.filter-empty-hint {
  margin: 10px 0 0;
  color: #9aa5b7;
  font-size: 10px;
}

.filter-divider {
  height: 1px;
  margin: 19px 0;
  background: #edf0f5;
}

/* CÁC Ô BỘ LỌC */

.filter-controls-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 15px;
}

.filter-field {
  min-width: 0;
}

.filter-field > label {
  display: flex;
  align-items: center;
  gap: 7px;
  margin-bottom: 9px;
  color: #35435d;
  font-size: 10.5px;
  font-weight: 850;
}

.filter-field > label i {
  color: #5374df;
  font-size: 12px;
}

.filter-input-wrap {
  position: relative;
  display: flex;
  align-items: center;
  min-width: 0;
  height: 43px;
  border: 1px solid #e2e8f2;
  border-radius: 10px;
  background: #fff;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.filter-input-wrap:focus-within {
  border-color: #7993ed;
  box-shadow: 0 0 0 3px rgba(72, 105, 226, 0.09);
}

.filter-input-wrap select,
.filter-input-wrap input {
  width: 100%;
  height: 100%;
  min-width: 0;
  padding: 0 12px;
  border: 0;
  outline: 0;
  border-radius: inherit;
  color: #35435d;
  background: transparent;
  font-family: inherit;
  font-size: 10.5px;
  font-weight: 700;
}

.filter-input-wrap select {
  padding-right: 31px;
  appearance: none;
  cursor: pointer;
}

.filter-input-wrap input::placeholder {
  color: #a6afbe;
  font-size: 10px;
  font-weight: 500;
}

.filter-input-wrap select:disabled {
  color: #a6afbe;
  background: #f7f8fb;
  cursor: not-allowed;
}

.filter-input-wrap input::-webkit-inner-spin-button,
.filter-input-wrap input::-webkit-outer-spin-button {
  margin: 0;
  appearance: none;
}

.select-arrow {
  position: absolute;
  top: 50%;
  right: 12px;
  color: #8794ad;
  font-size: 9px;
  pointer-events: none;
  transform: translateY(-50%);
}

.input-suffix {
  flex: 0 0 auto;
  padding-right: 11px;
  color: #9aa5b7;
  font-size: 10px;
  font-weight: 800;
}

.filter-field > small {
  display: block;
  margin-top: 7px;
  color: #a0aabb;
  font-size: 9px;
  line-height: 1.4;
}

/* KHOẢNG GIÁ NHANH */

.price-preset-section {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 13px;
  margin-top: 20px;
}

.preset-title {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  color: #64728a;
  font-size: 10px;
  font-weight: 850;
}

.preset-title i {
  color: #f0a43d;
}

.price-presets {
  display: flex;
  flex-wrap: wrap;
  gap: 7px;
}

.price-presets button {
  min-height: 30px;
  padding: 0 10px;
  border: 1px solid #e7ebf3;
  border-radius: 8px;
  color: #72809a;
  background: #fff;
  font-family: inherit;
  font-size: 9.5px;
  font-weight: 750;
  cursor: pointer;
  transition: 0.2s ease;
}

.price-presets button:hover {
  border-color: #bdcbf7;
  color: #4264d1;
  background: #f5f7ff;
}

.price-presets button.active {
  border-color: #5d7de9;
  color: #4262cd;
  background: #edf1ff;
}

/* FOOTER BỘ LỌC */

.filter-panel-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-top: 20px;
  padding-top: 14px;
  border-top: 1px solid #edf0f5;
}

.filter-result-info {
  display: inline-flex;
  align-items: center;
  gap: 9px;
  color: #7d899e;
  font-size: 10px;
}

.filter-result-info strong {
  color: #4168df;
  font-weight: 900;
}

.filter-result-icon {
  display: grid;
  width: 23px;
  height: 23px;
  place-items: center;
  border-radius: 7px;
  color: #15966d;
  background: #e8f8f1;
  font-size: 10px;
}

/* KẾT QUẢ RỖNG */

.filter-no-results {
  display: flex;
  min-height: 310px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 35px 20px;
  border: 1px dashed #dce3ef;
  border-radius: 18px;
  background: rgba(255, 255, 255, 0.75);
  text-align: center;
}

.no-result-icon {
  display: grid;
  width: 65px;
  height: 65px;
  margin-bottom: 14px;
  place-items: center;
  border-radius: 20px;
  color: #6885df;
  background: #edf2ff;
  font-size: 23px;
}

.filter-no-results h2 {
  margin: 0 0 8px;
  color: #283650;
  font-size: 18px;
  font-weight: 850;
}

.filter-no-results p {
  margin: 0 0 17px;
  color: #8994a7;
  font-size: 11px;
}

/* THÔNG TIN THƯƠNG HIỆU TRÊN CARD */

.product-brand {
  margin: 0 0 7px;
  color: #6f82b8;
  font-size: 10px;
  font-weight: 800;
}

.product-brand i {
  margin-right: 4px;
  font-size: 10px;
}

.selling-label.out-of-stock {
  color: #df8a3d;
}

.selling-label.out-of-stock span {
  background: #f0a54d;
  box-shadow: 0 0 0 3px #fff3e3;
}

/* RESPONSIVE */

@media (max-width: 1050px) {
  .filter-controls-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 650px) {
  .filter-panel {
    padding: 18px 15px;
    border-radius: 17px;
  }

  .filter-panel-header {
    align-items: flex-start;
  }

  .filter-heading-icon {
    flex-basis: 40px;
    width: 40px;
    height: 40px;
    border-radius: 12px;
  }

  .filter-heading h2 {
    font-size: 16px;
  }

  .filter-heading p {
    font-size: 10px;
  }

  .filter-reset {
    min-height: 32px;
    padding: 0 9px;
    font-size: 9px;
  }

  .filter-controls-grid {
    grid-template-columns: 1fr;
    gap: 13px;
  }

  .category-filter {
    padding: 14px 12px;
  }

  .category-chips {
    flex-wrap: nowrap;
    overflow-x: auto;
    padding-bottom: 6px;
  }

  .category-chip {
    flex: 0 0 auto;
  }

  .price-preset-section {
    align-items: flex-start;
    flex-direction: column;
    gap: 9px;
  }

  .filter-panel-footer {
    align-items: flex-start;
    flex-direction: column;
  }
}

@media (max-width: 420px) {
  .filter-panel-header {
    flex-wrap: wrap;
  }

  .filter-heading {
    width: 100%;
  }

  .filter-reset {
    margin-left: auto;
  }
}













.search-page,
.search-page * {
  box-sizing: border-box;
}

.search-page {
  --ink: #17233d;
  --muted: #7c899f;
  --blue: #315ee8;
  --line: #e6ebf3;
  position: relative;
  isolation: isolate;
  min-height: calc(100vh - 88px);
  overflow: hidden;
  padding: 42px 28px 34px;
  background: #f5f7fb;
  color: var(--ink);
  font-family: 'Be Vietnam Pro', 'Inter', system-ui, sans-serif;
}

.ambient {
  position: absolute;
  z-index: -1;
  width: 430px;
  height: 430px;
  border-radius: 50%;
  filter: blur(95px);
  pointer-events: none;
  opacity: 0.38;
}

.ambient-blue {
  top: -230px;
  left: -140px;
  background: #d6e2ff;
}

.ambient-red {
  top: 260px;
  right: -300px;
  background: #ffe1e6;
  opacity: 0.24;
}

.search-shell {
  width: min(1510px, 100%);
  margin: 0 auto;
}

.results-header {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 28px;
  margin-bottom: 30px;
}

.heading-copy {
  min-width: 0;
}

.eyebrow {
  display: inline-flex;
  align-items: center;
  gap: 9px;
  color: #4969cb;
  font-size: 10px;
  font-weight: 850;
  letter-spacing: 1.8px;
}

.eyebrow-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #4169ee;
  box-shadow: 0 0 0 4px #e5ebff;
}

.results-header h1 {
  margin: 13px 0 8px;
  color: #17233d;
  font-size: clamp(28px, 3.2vw, 39px);
  font-weight: 850;
  letter-spacing: -1.3px;
  line-height: 1.18;
}

.results-header h1 span {
  color: #4168ed;
}

.heading-copy > p {
  margin: 0;
  color: #7d899e;
  font-size: 13px;
  line-height: 1.7;
}

.active-query {
  display: inline-flex;
  align-items: center;
  gap: 9px;
  margin-top: 15px;
  padding: 7px 9px 7px 12px;
  border: 1px solid #dce5ff;
  border-radius: 999px;
  background: #fff;
  color: #3453aa;
  font-size: 11px;
}

.query-label {
  color: #8995aa;
}

.active-query strong {
  font-size: 11px;
}

.active-query button {
  display: grid;
  width: 22px;
  height: 22px;
  padding: 0;
  place-items: center;
  border: 0;
  border-radius: 50%;
  background: #edf2ff;
  color: #4563bc;
  cursor: pointer;
}

.results-controls {
  display: flex;
  flex-shrink: 0;
  align-items: center;
  gap: 12px;
}

.result-count {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 118px;
  padding: 10px 13px;
  border: 1px solid #e4eaf4;
  border-radius: 13px;
  background: rgba(255, 255, 255, 0.82);
}

.count-icon {
  display: grid;
  width: 34px;
  height: 34px;
  place-items: center;
  border-radius: 10px;
  background: #edf2ff;
  color: #4165df;
}

.result-count strong,
.result-count small {
  display: block;
}

.result-count strong {
  color: #1c2a44;
  font-size: 15px;
  line-height: 1.1;
}

.result-count small {
  margin-top: 3px;
  color: #8894a8;
  font-size: 10px;
}

.sort-control {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 170px;
  padding: 8px 34px 8px 12px;
  border: 1px solid #e4eaf4;
  border-radius: 13px;
  background: rgba(255, 255, 255, 0.9);
}

.sort-control > span {
  color: #8a95a8;
  font-size: 9px;
  font-weight: 700;
}

.sort-control select {
  width: 100%;
  appearance: none;
  border: 0;
  outline: 0;
  background: transparent;
  color: #293853;
  font: inherit;
  font-size: 11px;
  font-weight: 750;
  cursor: pointer;
}

.sort-control > i {
  position: absolute;
  top: 50%;
  right: 13px;
  color: #7f8ca2;
  font-size: 10px;
  pointer-events: none;
  transform: translateY(-10%);
}

.section-caption {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 15px;
  color: #9aa5b8;
  font-size: 9px;
  font-weight: 800;
  letter-spacing: 1.2px;
}

.caption-line {
  width: 34px;
  height: 1px;
  background: #cfd8e9;
}

.product-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 22px;
  align-items: stretch;
}

.product-card {
  display: flex;
  min-width: 0;
  flex-direction: column;
  overflow: hidden;
  border: 1px solid #e5eaf3;
  border-radius: 19px;
  background: #fff;
  box-shadow: 0 8px 28px rgba(30, 48, 82, 0.045);
  transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
}

.product-card:hover {
  transform: translateY(-5px);
  border-color: #d8e1f6;
  box-shadow: 0 18px 38px rgba(30, 48, 82, 0.095);
}

.product-visual {
  position: relative;
  display: block;
  width: 100%;
  height: 226px;
  min-height: 226px;
  margin: 0;
  padding: 0;
  overflow: hidden;
  border: 0;
  border-bottom: 1px solid #edf0f6;
  border-radius: 0;
  background: linear-gradient(145deg, #f8faff 0%, #eef2f9 100%);
  cursor: pointer;
}

.visual-frame {
  display: flex;
  width: 100%;
  height: 100%;
  min-width: 0;
  min-height: 0;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  padding: 15px;
}

.visual-frame img {
  display: block;
  width: 100%;
  height: 100%;
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
  object-position: center;
  transition: transform 0.28s ease;
}

.product-card:hover .visual-frame img {
  transform: scale(1.035);
}

.product-id {
  position: absolute;
  top: 13px;
  left: 13px;
  padding: 6px 9px;
  border: 1px solid rgba(224, 231, 243, 0.95);
  border-radius: 8px;
  background: rgba(255, 255, 255, 0.94);
  color: #64738f;
  font-size: 10px;
  font-weight: 850;
}

.visual-action {
  position: absolute;
  right: 13px;
  bottom: 13px;
  display: grid;
  width: 31px;
  height: 31px;
  place-items: center;
  border: 1px solid rgba(225, 232, 244, 0.9);
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.92);
  color: #4c69cf;
  font-size: 11px;
  opacity: 0;
  transform: translateY(4px);
  transition: 0.2s ease;
}

.product-card:hover .visual-action {
  opacity: 1;
  transform: translateY(0);
}

.image-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 9px;
  color: #9ba8bc;
  font-size: 11px;
}

.image-placeholder i {
  font-size: 32px;
}

.product-content {
  display: flex;
  flex: 1;
  min-width: 0;
  flex-direction: column;
  padding: 17px 17px 16px;
}

.product-overline {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  min-height: 17px;
}

.category-label {
  overflow: hidden;
  color: #6379b5;
  font-size: 9px;
  font-weight: 850;
  letter-spacing: 0.9px;
  text-overflow: ellipsis;
  text-transform: uppercase;
  white-space: nowrap;
}

.selling-label {
  display: inline-flex;
  flex-shrink: 0;
  align-items: center;
  gap: 5px;
  color: #26916e;
  font-size: 9px;
  font-weight: 750;
}

.selling-label span {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: #31b486;
  box-shadow: 0 0 0 3px #e5f7f0;
}

.product-name {
  display: -webkit-box;
  min-height: 48px;
  margin: 11px 0 6px;
  overflow: hidden;
  color: #1b2943;
  font-size: 15px;
  font-weight: 820;
  line-height: 1.55;
  overflow-wrap: anywhere;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.product-description {
  display: -webkit-box;
  min-height: 35px;
  margin: 0;
  overflow: hidden;
  color: #8792a5;
  font-size: 10.5px;
  line-height: 1.65;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.description-placeholder {
  color: #b0b8c5;
}

.product-divider {
  height: 1px;
  margin: 14px 0 12px;
  background: #edf0f5;
}

.product-bottom {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 8px;
  margin-top: auto;
}

.price-block > span,
.price-block > strong {
  display: block;
}

.price-block > span {
  margin-bottom: 5px;
  color: #9aa4b5;
  font-size: 8px;
  font-weight: 800;
  letter-spacing: 0.9px;
}

.price-block > strong {
  color: #e4495b;
  font-size: 19px;
  font-weight: 900;
  letter-spacing: -0.4px;
  white-space: nowrap;
}

.shop-mark {
  padding-bottom: 3px;
  color: #1c936f;
  font-size: 9px;
  font-weight: 850;
  letter-spacing: 0.6px;
  white-space: nowrap;
}

.shop-mark span {
  color: #2d405e;
}

.product-button {
  display: flex;
  width: 100%;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-top: 15px;
  padding: 12px 14px;
  border: 1px solid #dce5ff;
  border-radius: 11px;
  background: #f4f6ff;
  color: #315bd9;
  font: inherit;
  font-size: 11px;
  font-weight: 850;
  cursor: pointer;
  transition: background 0.2s ease, color 0.2s ease, border-color 0.2s ease;
}

.product-button span {
  flex: 1;
  text-align: center;
}

.product-button i {
  font-size: 11px;
  transition: transform 0.2s ease;
}

.product-button:hover {
  border-color: #315bd9;
  background: #315bd9;
  color: #fff;
}

.product-button:hover i {
  transform: translateX(3px);
}

/* Loading skeleton */
.skeleton-card {
  pointer-events: none;
}

.skeleton-image,
.skeleton-line,
.skeleton-button {
  background: linear-gradient(90deg, #edf1f7 25%, #f7f9fc 40%, #edf1f7 65%);
  background-size: 300% 100%;
  animation: shimmer 1.35s ease infinite;
}

.skeleton-image {
  height: 226px;
}

.skeleton-content {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 12px;
  padding: 18px;
}

.skeleton-line {
  width: 100%;
  height: 12px;
  border-radius: 7px;
}

.skeleton-line.short { width: 42%; height: 9px; }
.skeleton-line.medium { width: 72%; }
.skeleton-line.price { width: 55%; height: 19px; margin-top: auto; }
.skeleton-button { height: 42px; margin-top: 4px; border-radius: 10px; }

@keyframes shimmer {
  0% { background-position: 100% 0; }
  100% { background-position: -100% 0; }
}

/* Empty and error states */
.state-panel {
  display: flex;
  min-height: 390px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 44px 24px;
  border: 1px solid #e5eaf3;
  border-radius: 22px;
  background: rgba(255, 255, 255, 0.92);
  box-shadow: 0 12px 35px rgba(30, 48, 82, 0.045);
  text-align: center;
}

.state-icon,
.empty-visual {
  display: grid;
  width: 76px;
  height: 76px;
  margin-bottom: 19px;
  place-items: center;
  border-radius: 23px;
  background: #eef2ff;
  color: #6680d7;
  font-size: 28px;
}

.error-icon {
  background: #fff0f0;
  color: #dc646c;
}

.state-panel h2 {
  margin: 0 0 9px;
  color: #1d2b45;
  font-size: 22px;
  font-weight: 850;
}

.state-panel p {
  max-width: 520px;
  margin: 0 0 22px;
  color: #7d899e;
  font-size: 12px;
  line-height: 1.8;
}

.state-panel p strong {
  color: #3454af;
}

.empty-visual {
  position: relative;
  font-size: 29px;
}

.empty-visual span {
  position: absolute;
  top: -5px;
  right: -5px;
  display: grid;
  width: 25px;
  height: 25px;
  place-items: center;
  border: 3px solid white;
  border-radius: 50%;
  background: #f06e7b;
  color: white;
  font-size: 12px;
  font-weight: 900;
}

.empty-eyebrow {
  margin-bottom: 10px;
  color: #91a0ba;
  font-size: 9px;
  font-weight: 850;
  letter-spacing: 1.5px;
}

.state-action {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 9px;
  min-height: 42px;
  padding: 0 18px;
  border: 0;
  border-radius: 11px;
  background: #315ee8;
  color: #fff;
  font: inherit;
  font-size: 11px;
  font-weight: 850;
  cursor: pointer;
  box-shadow: 0 8px 18px rgba(49, 94, 232, 0.18);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.state-action:hover {
  transform: translateY(-2px);
  box-shadow: 0 11px 22px rgba(49, 94, 232, 0.24);
}

.search-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  margin-top: 34px;
  padding-top: 18px;
  border-top: 1px solid #e4e9f1;
  color: #929db0;
  font-size: 10px;
}

.footer-brand {
  color: #344866;
  font-size: 12px;
  font-weight: 900;
  letter-spacing: 1.4px;
}

.footer-brand span {
  color: #4168ed;
}

@media (max-width: 1180px) {
  .product-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 850px) {
  .search-page {
    padding: 30px 18px;
  }

  .results-header {
    align-items: flex-start;
    flex-direction: column;
  }

  .results-controls {
    width: 100%;
    justify-content: space-between;
  }

  .product-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
  }
}

@media (max-width: 520px) {
  .search-page {
    padding: 23px 12px 28px;
  }

  .results-header h1 {
    font-size: 28px;
  }

  .results-controls {
    align-items: stretch;
  }

  .result-count {
    min-width: 100px;
    padding: 8px;
  }

  .sort-control {
    min-width: 0;
    flex: 1;
  }

  .product-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 11px;
  }

  .product-visual,
  .skeleton-image {
    height: 160px;
    min-height: 160px;
  }

  .visual-frame {
    padding: 9px;
  }

  .product-content {
    padding: 12px;
  }

  .product-overline {
    align-items: flex-start;
    flex-direction: column;
    gap: 5px;
  }

  .product-name {
    min-height: 42px;
    font-size: 12px;
  }

  .product-description {
    min-height: 31px;
    font-size: 9px;
  }

  .price-block > strong {
    font-size: 14px;
  }

  .shop-mark {
    font-size: 8px;
  }

  .product-button {
    padding: 10px 8px;
    font-size: 10px;
  }

  .search-footer {
    align-items: flex-start;
    flex-direction: column;
  }
}
</style>
