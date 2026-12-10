
/* =====================================
   KONFIRMASI HAPUS DATA
===================================== */

function konfirmasiHapus() {
    return confirm("Apakah kamu yakin ingin menghapus data ini?");
}

/* =====================================
   KONFIRMASI LOGOUT
===================================== */

function konfirmasiLogout() {
    return confirm("Apakah kamu yakin ingin keluar dari akun?");
}

/* =====================================
   MENAMPILKAN NAMA FILE FOTO
===================================== */

function tampilkanNamaFile(input) {
    const tempatNama = document.getElementById("nama-file");

    if (!tempatNama) {
        return;
    }

    if (input.files && input.files.length > 0) {
        const file = input.files[0];

        tempatNama.textContent = "File dipilih: " + file.name;
    } else {
        tempatNama.textContent = "";
    }
}

/* =====================================
   NOTIFIKASI ALERT OTOMATIS
===================================== */

document.addEventListener("DOMContentLoaded", function () {

    const alerts = document.querySelectorAll(".alert");

    alerts.forEach(function (alert) {

        setTimeout(function () {

            alert.style.transition = "opacity 0.5s ease";
            alert.style.opacity = "0";

            setTimeout(function () {
                alert.remove();
            }, 500);

        }, 4000);

    });

});
