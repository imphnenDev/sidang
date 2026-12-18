<?php

if (getenv('SIDANG_UI_TEST') !== '1') {
    http_response_code(403);
    exit('Set SIDANG_UI_TEST=1 to run this UI test.');
}

define('BASE_URL', '');
$pilihanMahasiswa = [
    ['mahasiswa_id' => 1, 'mahasiswa' => 'Individu', 'nim' => '1', 'pendaftaran_id' => 1, 'kelompok_id' => null],
    ['mahasiswa_id' => 2, 'mahasiswa' => 'Anggota A', 'nim' => '2', 'pendaftaran_id' => 2, 'kelompok_id' => 10],
    ['mahasiswa_id' => 3, 'mahasiswa' => 'Anggota B', 'nim' => '3', 'pendaftaran_id' => 2, 'kelompok_id' => 10],
    ['mahasiswa_id' => 4, 'mahasiswa' => 'Pengajuan Lain', 'nim' => '4', 'pendaftaran_id' => 3, 'kelompok_id' => 10],
];
foreach ($pilihanMahasiswa as &$pilihan) {
    $pilihan += ['pilihan_dosen_nama' => '', 'program_studi' => '', 'kelas' => ''];
}
unset($pilihan);
$dosenList = [['dosen_id' => 1, 'dosen' => 'Dosen Satu', 'nip' => '1']];
$rows = [[
    'dosen_id' => 1,
    'dosen' => 'Dosen Satu',
    'nip' => '1',
    'total_mahasiswa' => 1,
    'mahasiswa' => [[
        'mahasiswa_id' => 5, 'nama' => 'Sudah Dibimbing', 'nim' => '5',
        'program_studi' => '', 'kelas' => '', 'status_bimbingan' => 'aktif',
    ]],
]];
require __DIR__ . '/../views/komite/pembagianBimbingan/form.php';
require __DIR__ . '/../views/layout/footer.php';
?>
<pre id="test-result">Running</pre>
<script>
(function () {
    var failures = [];
    function check(condition, message) {
        if (!condition) failures.push(message);
    }
    function ids(form) {
        return Array.from(form.querySelectorAll('input[name="mahasiswa_ids[]"]'))
            .map(function (input) { return input.value; }).sort().join(',');
    }
    function select(form, id) {
        form.querySelector('.js-student-choice[data-student-id="' + id + '"]').click();
    }
    function remove(form, id) {
        form.querySelector('.js-remove-student[data-student-id="' + id + '"]').click();
    }

    var add = document.querySelector('#modalFormPembagianBimbingan-tambah form');
    var edit = document.querySelector('#modalFormPembagianBimbingan-ubah-1 form');
    select(add, 1);
    check(ids(add) === '1', 'Mahasiswa individu harus dipilih sendiri.');
    select(add, 2);
    check(ids(add) === '1,2,3', 'Anggota satu pengajuan harus dipilih bersama.');
    remove(add, 3);
    check(ids(add) === '1,2', 'Anggota kelompok harus dapat dihapus sendiri.');
    select(add, 3);
    check(ids(add) === '1,2,3', 'Memilih ulang anggota tidak boleh menggandakan mahasiswa.');
    select(add, 4);
    check(ids(add) === '1,2,3,4', 'Pengajuan lain harus tetap dapat dipilih sendiri.');

    select(edit, 3);
    check(ids(edit) === '2,3,5', 'Tambah mahasiswa pada edit harus memilih anggota kelompok yang tersedia.');
    remove(edit, 2);
    check(ids(edit) === '3,5', 'Edit harus dapat melepas satu anggota tanpa melepas yang lain.');
    remove(edit, 5);
    check(ids(edit) === '3', 'Mahasiswa yang sudah terdaftar harus dapat dilepas sendiri.');
    document.getElementById('test-result').textContent = failures.length ? failures.join('\n') : 'PASS';
})();
</script>
