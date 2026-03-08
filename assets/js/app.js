// Müşteri Takip Sistemi - Ana JavaScript

document.addEventListener('DOMContentLoaded', function () {

    // --- Canlı tablo arama ---
    const aramaInput = document.getElementById('aramaInput');
    if (aramaInput) {
        aramaInput.addEventListener('keyup', function () {
            const filtre = this.value.toLowerCase();
            const satirlar = document.querySelectorAll('.arama-tablosu tbody tr');
            satirlar.forEach(satir => {
                const metin = satir.textContent.toLowerCase();
                satir.style.display = metin.includes(filtre) ? '' : 'none';
            });
        });
    }

    // --- Barkod okuma alanı odaklanma ---
    const barkodInput = document.getElementById('barkodInput');
    if (barkodInput) {
        barkodInput.focus();
        barkodInput.addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const form = document.getElementById('barkodForm');
                if (form) form.submit();
            }
        });
    }

    // --- Otomatik Flash mesaj kapat ---
    const alerts = document.querySelectorAll('.alert.alert-success, .alert.alert-info');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 4000);
    });

    // --- Silme onayı ---
    document.querySelectorAll('.silme-onay').forEach(btn => {
        btn.addEventListener('click', function (e) {
            if (!confirm('Bu kaydı silmek istediğinizden emin misiniz?')) {
                e.preventDefault();
            }
        });
    });

    // --- Tarih hesaplama (taahhüt kalan gün) ---
    document.querySelectorAll('[data-bitis]').forEach(el => {
        const bitis = new Date(el.dataset.bitis);
        const bugun = new Date();
        bugun.setHours(0, 0, 0, 0);
        const fark = Math.ceil((bitis - bugun) / (1000 * 60 * 60 * 24));
        let cls = 'gun-normal';
        let metin = fark + ' gün';
        if (fark < 0) {
            cls = 'gun-gecmis';
            metin = 'Süresi doldu';
        } else if (fark <= 7) {
            cls = 'gun-kritik';
        } else if (fark <= 30) {
            cls = 'gun-uyari';
        }
        el.innerHTML = '<span class="gun-sayaci ' + cls + '">' + metin + '</span>';
    });

    // --- Para girişi formatla ---
    document.querySelectorAll('.para-input').forEach(input => {
        input.addEventListener('blur', function () {
            const val = parseFloat(this.value.replace(',', '.'));
            if (!isNaN(val)) this.value = val.toFixed(2);
        });
    });

    // --- Tooltip başlat ---
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.forEach(el => new bootstrap.Tooltip(el));

    // --- DataTable benzeri sayfalama (basit) ---
    paginate('.paginated-table', 15);

});

// Basit sayfalama fonksiyonu
function paginate(selector, perPage) {
    const tables = document.querySelectorAll(selector);
    tables.forEach(table => {
        const tbody = table.querySelector('tbody');
        if (!tbody) return;
        const rows = Array.from(tbody.querySelectorAll('tr'));
        if (rows.length <= perPage) return;

        let currentPage = 1;
        const totalPages = Math.ceil(rows.length / perPage);

        function showPage(page) {
            rows.forEach((row, i) => {
                row.style.display = (i >= (page - 1) * perPage && i < page * perPage) ? '' : 'none';
            });
        }

        // Sayfalama kontrolleri
        const nav = document.createElement('nav');
        nav.className = 'mt-2';
        const ul = document.createElement('ul');
        ul.className = 'pagination pagination-sm justify-content-end';

        for (let i = 1; i <= totalPages; i++) {
            const li = document.createElement('li');
            li.className = 'page-item' + (i === 1 ? ' active' : '');
            li.innerHTML = '<a class="page-link" href="#">' + i + '</a>';
            li.addEventListener('click', function (e) {
                e.preventDefault();
                ul.querySelectorAll('.page-item').forEach(x => x.classList.remove('active'));
                li.classList.add('active');
                currentPage = i;
                showPage(i);
            });
            ul.appendChild(li);
        }

        nav.appendChild(ul);
        table.parentNode.insertBefore(nav, table.nextSibling);
        showPage(1);
    });
}
