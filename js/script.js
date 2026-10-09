document.addEventListener('DOMContentLoaded', function () {
    var metodeRadios = document.querySelectorAll('input[name="metode"]');
    var buktiGroup = document.getElementById('group-bukti');

    function toggleBukti() {
        if (buktiGroup) {
            var transfer = document.querySelector('input[name="metode"]:checked');
            var tampilkan = transfer && transfer.value === 'Transfer';
            buktiGroup.style.display = tampilkan ? 'block' : 'none';
            var input = buktiGroup.querySelector('input[type="file"]');
            if (input) {
                input.required = tampilkan;
            }
        }
    }

    metodeRadios.forEach(function (r) {
        r.addEventListener('change', toggleBukti);
    });
    toggleBukti();
});