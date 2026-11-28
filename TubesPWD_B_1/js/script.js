// Daftar Prodi untuk tiap Fakultas.
var DATA_PRODI = {
    "FTI": [
        "Informatika",
        "Sistem Informasi",
        "Teknik Industri",
        "Teknik Industri Internasional"
    ],
    "Teknik": [
        "Arsitektur",
        "Teknik Sipil",
        "Teknik Sipil Internasional"
    ],
    "FBE": [
        "Manajemen",
        "Akuntansi",
        "Ekonomi Pembangunan",
        "Manajemen Internasional",
        "Akuntansi Internasional"
    ],
    "Hukum": [
        "Ilmu Hukum",
        "Hukum Internasional"
    ],
    "FISIP": [
        "Ilmu Komunikasi",
        "Ilmu Komunikasi Internasional",
        "Sosiologi"
    ],
    "Kedokteran": [
        "Kedokteran"
    ],
    "Teknobiologi": [
        "Biologi",
        "Teknologi Pangan"
    ]
};

/* -----------------------------------------
   TAMPIL / SEMBUNYIKAN PASSWORD KHUSUS ADMIN
   ----------------------------------------- */
function cekRoleAdmin() {
    var boxKode = document.getElementById("grup-kode-admin") || document.getElementById("box-kode-admin");
    var modalBoxKode = document.getElementById("modal-box-kode-admin");

    var isAdmin = false;
    var radioAdmin = document.getElementById("role_admin");
    var selectRole = document.getElementById("role");
    var modalRadioAdmin = document.getElementById("modal_role_admin");

    if ((radioAdmin && radioAdmin.checked) || (selectRole && selectRole.value === "admin")) {
        isAdmin = true;
    }

    if (boxKode) {
        boxKode.style.display = isAdmin ? "block" : "none";
    }

    if (modalBoxKode) {
        modalBoxKode.style.display = (modalRadioAdmin && modalRadioAdmin.checked) ? "block" : "none";
    }
}

function pasangEventRoleAdmin() {
    var radioMahasiswa = document.getElementById("role_mahasiswa");
    var radioAdmin = document.getElementById("role_admin");
    var selectRole = document.getElementById("role");
    var modalRadioMahasiswa = document.getElementById("modal_role_mahasiswa");
    var modalRadioAdmin = document.getElementById("modal_role_admin");

    if (radioMahasiswa) {
        radioMahasiswa.addEventListener("change", cekRoleAdmin, false);
    }
    if (radioAdmin) {
        radioAdmin.addEventListener("change", cekRoleAdmin, false);
    }
    if (selectRole) {
        selectRole.addEventListener("change", cekRoleAdmin, false);
    }
    if (modalRadioMahasiswa) {
        modalRadioMahasiswa.addEventListener("change", cekRoleAdmin, false);
    }
    if (modalRadioAdmin) {
        modalRadioAdmin.addEventListener("change", cekRoleAdmin, false);
    }
}

function togglePassword(idPassword, tombol) {
    var password = document.getElementById(idPassword);

    if (!password) {
        return;
    }

    if (password.type === "password") {
        password.type = "text";
        tombol.innerHTML = "Sembunyikan";
    } else {
        password.type = "password";
        tombol.innerHTML = "Tampilkan";
    }
}

/* -----------------------------------------
   DEPENDENT DROPDOWN: Fakultas -> Prodi
   ----------------------------------------- */
function isiPilihanProdi(idFakultas, idProdi, mode) {
    var fakultas = document.getElementById(idFakultas);
    var prodi = document.getElementById(idProdi);
    if (!fakultas || !prodi) {
        return;
    }

    var fakultasTerpilih = fakultas.value;
    var prodiLama = prodi.getAttribute("data-selected") || prodi.value;
    var daftar = [];
    var i;
    var kunci;

    prodi.options.length = 0;

    if (mode === "filter") {
        prodi.disabled = false;
        prodi.options[0] = new Option("Semua Prodi", "Semua");

        if (DATA_PRODI[fakultasTerpilih]) {
            daftar = DATA_PRODI[fakultasTerpilih];
        } else {
            for (kunci in DATA_PRODI) {
                if (DATA_PRODI.hasOwnProperty(kunci)) {
                    daftar = daftar.concat(DATA_PRODI[kunci]);
                }
            }
        }
    } else {
        if (!DATA_PRODI[fakultasTerpilih]) {
            prodi.options[0] = new Option("-- Pilih Fakultas dulu --", "");
            prodi.disabled = true;
            return;
        }
        prodi.disabled = false;
        prodi.options[0] = new Option("-- Pilih Prodi --", "");
        daftar = DATA_PRODI[fakultasTerpilih];
    }

    for (i = 0; i < daftar.length; i++) {
        prodi.options[prodi.options.length] = new Option(daftar[i], daftar[i]);
    }

    for (i = 0; i < prodi.options.length; i++) {
        if (prodi.options[i].value === prodiLama) {
            prodi.selectedIndex = i;
            break;
        }
    }

    prodi.removeAttribute("data-selected");
}

function pasangDropdownProdi(idFakultas, idProdi, mode) {
    var fakultas = document.getElementById(idFakultas);
    if (!fakultas || !document.getElementById(idProdi)) {
        return;
    }
    isiPilihanProdi(idFakultas, idProdi, mode);
    fakultas.addEventListener("change", function () {
        isiPilihanProdi(idFakultas, idProdi, mode);
    }, false);
}

/* -----------------------------------------
   VALIDASI FORM KIRIM MENFESS
   ----------------------------------------- */
function validasiMenfess() {
    if (document.body.className.indexOf("belum-login") !== -1) {
        bukaModalLogin();
        return false;
    }

    var fakultas = document.getElementById("fakultas").value;
    var prodi = document.getElementById("prodi").value;
    var tujuan = document.getElementById("tujuan").value.replace(/^\s+|\s+$/g, "");
    var pesan = document.getElementById("pesan").value.replace(/^\s+|\s+$/g, "");

    if (fakultas === "") {
        alert("Mohon pilih Fakultas tujuan terlebih dahulu!");
        document.getElementById("fakultas").focus();
        return false;
    }

    if (prodi === "" || prodi === "Semua") {
        alert("Mohon pilih Program Studi (Prodi) yang sesuai!");
        document.getElementById("prodi").focus();
        return false;
    }

    if (tujuan === "") {
        alert("Kolom 'Untuk (To)' tidak boleh kosong! Cth: Dosen Wali / Teman seangkatan.");
        document.getElementById("tujuan").focus();
        return false;
    }

    if (pesan === "") {
        alert("Pesan menfess atau curhatanmu masih kosong! Tuliskan sesuatu sebelum mengirim.");
        document.getElementById("pesan").focus();
        return false;
    }

    if (pesan.toUpperCase().indexOf("!AFS") !== 0) {
        pesan = "!AFS " + pesan;
    }
    document.getElementById("pesan").value = pesan;

    return true;
}

/* -----------------------------------------
   KONFIRMASI HAPUS
   ----------------------------------------- */
function konfirmasiHapus() {
    return confirm("Yakin ingin menghapus menfess ini? Tindakan ini tidak bisa dibatalkan.");
}

/* -----------------------------------------
   MODAL LOGIN
   ----------------------------------------- */
function bukaModalLogin() {
    var modal = document.getElementById("loginModal");
    if (modal) {
        modal.style.display = "flex";
    }
}

function tutupModalLogin() {
    var modal = document.getElementById("loginModal");
    if (modal) {
        modal.style.display = "none";
    }
}

function cekModalLoginOtomatis() {
    var belumLogin = document.body.className.indexOf("belum-login") !== -1;
    var diminta = window.location.search.indexOf("login=required") !== -1;
    if (belumLogin || diminta) {
        bukaModalLogin();
    }
}

window.addEventListener("load", function () {
    cekRoleAdmin();
    pasangEventRoleAdmin();
    pasangDropdownProdi("fakultas", "prodi", "form");
    pasangDropdownProdi("filter_fakultas", "filter_prodi", "filter");
    cekModalLoginOtomatis();
}, false);