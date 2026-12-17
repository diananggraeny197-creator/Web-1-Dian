// js/ui.js — render kartu dan pengelolaan status (DOM modern)
const KELAS_STATUS = {
  loading: "alert alert-info",
  empty: "alert alert-secondary",
  success: "alert alert-success",
  error: "alert alert-danger",
};

export function aturStatus(elemen, pesan, state) {
  elemen.className = KELAS_STATUS[state] || "alert alert-info";
  elemen.classList.add("status");
  elemen.textContent = pesan;
  elemen.dataset.state = state; // bukti untuk pengujian
  elemen.setAttribute("aria-live", state === "error" ? "assertive" : "polite");
}

export function bersihkanGrid(elemen) {
  elemen.replaceChildren(); // lebih aman daripada innerHTML = ""
}

/**
 * Membuat satu kartu dari <template>. Data ditulis dengan textContent,
 * bukan innerHTML, agar tidak menyuntikkan markup.
 */
export function kartuProduk(produk, template, saatDetail) {
  const frag = template.content.cloneNode(true);
  const kolom = frag.querySelector(".col-md-6");
  const kartu = frag.querySelector(".produk");
  kartu.dataset.id = String(produk.id);
  frag.querySelector(".card-title").textContent = produk.nama;
  frag.querySelector(".card-text").textContent =
    `Harga: Rp${produk.harga.toLocaleString("id-ID")} · ${produk.kategori}`;
  frag.querySelector(".kategori").textContent = produk.kategori;
  const tombol = frag.querySelector(".detail");
  tombol.addEventListener("click", () => saatDetail(produk));
  return kolom;
}

export function sembunyikanDaftarStatik(elemen) {
  elemen.classList.add("d-none"); // Enhancement: konten dasar tetap ada di HTML
}
