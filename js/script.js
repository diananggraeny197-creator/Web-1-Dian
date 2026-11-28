document.addEventListener('DOMContentLoaded', function () {
    var metodeRadios = document.querySelectorAll('input[name="metode"]');
    var buktiGroup = document.getElementById('group-bukti');
    var fileInput = document.getElementById('bukti');
    var fileError = document.getElementById('bukti-error');
    var checkoutForm = document.querySelector('.checkout-form');
    var maxFileSize = 2 * 1024 * 1024;
    var allowedTypes = ['image/jpeg', 'image/png'];

    function toggleBukti() {
        if (buktiGroup) {
            var transfer = document.querySelector('input[name="metode"]:checked');
            var tampilkan = transfer && transfer.value === 'Transfer';
            buktiGroup.style.display = tampilkan ? 'block' : 'none';
            if (!tampilkan) showFileError('');
        }
    }

    function showFileError(message) {
        if (!fileError) return;
        fileError.textContent = message;
        fileError.hidden = message === '';
    }

    function validateFile(required) {
        if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
            var message = required ? 'Bukti transfer wajib diunggah.' : '';
            showFileError(message);
            return !required;
        }

        var file = fileInput.files[0];
        var extension = file.name.split('.').pop().toLowerCase();
        if (['jpg', 'jpeg', 'png'].indexOf(extension) === -1 || allowedTypes.indexOf(file.type) === -1) {
            showFileError('Format bukti transfer harus JPG, JPEG, atau PNG.');
            return false;
        }
        if (file.size > maxFileSize) {
            showFileError('Ukuran file bukti transfer maksimal 2 MB.');
            return false;
        }

        showFileError('');
        return true;
    }

    metodeRadios.forEach(function (r) {
        r.addEventListener('change', toggleBukti);
    });

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            validateFile(false);
        });
    }

    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function (event) {
            var selectedMethod = document.querySelector('input[name="metode"]:checked');
            var requiresFile = selectedMethod && selectedMethod.value === 'Transfer';
            if (!validateFile(requiresFile)) {
                event.preventDefault();
                if (buktiGroup) buktiGroup.style.display = 'block';
                if (fileInput) fileInput.focus();
            }
        });
    }

    toggleBukti();
});