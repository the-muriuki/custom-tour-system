document.addEventListener('DOMContentLoaded', function() {

    // --- Tabs Logic ---
    const tabBtns = document.querySelectorAll('.cts-tab-btn');
    const tabPanes = document.querySelectorAll('.cts-tab-pane');

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const target = this.getAttribute('data-target');

            // Remove active class
            tabBtns.forEach(b => b.classList.remove('active'));
            tabPanes.forEach(p => p.classList.remove('active'));
            tabPanes.forEach(p => p.style.display = 'none');

            // Add active class
            this.classList.add('active');
            const targetPane = document.getElementById(target);
            if(targetPane) {
                targetPane.style.display = 'block';
                setTimeout(() => targetPane.classList.add('active'), 10);
            }
        });
    });

    // --- Mobile Sidebar Toggle ---
    window.toggleMobileSidebar = function() {
        const sidebar = document.getElementById('cts-main-sidebar');
        if(sidebar) {
            sidebar.classList.toggle('mobile-active');
        }
    };

    // --- Mock Price Calculator ---
    const calcForm = document.getElementById('cts-calc-form');
    if(calcForm) {
        calcForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const btn = this.querySelector('.btn-calc');
            const originalText = btn.textContent;
            btn.textContent = 'Calculating...';
            btn.disabled = true;

            // Mock Delay
            setTimeout(() => {
                const adults = parseInt(document.getElementById('cts_adults').value) || 1;
                const children = parseInt(document.getElementById('cts_children').value) || 0;

                // Mock Logic
                const basePrice = 1250;
                const childPrice = basePrice * 0.6;

                const total = (adults * basePrice) + (children * childPrice);

                // Update Display
                document.getElementById('disp_total').textContent = '$' + total.toLocaleString();
                document.getElementById('disp_adult').textContent = '$' + basePrice.toLocaleString();

                if(children > 0) {
                    document.getElementById('child_info_line').textContent = 'Child: $' + childPrice.toLocaleString();
                } else {
                    document.getElementById('child_info_line').textContent = '';
                }

                // Show Results
                const results = document.getElementById('cts-result-box');
                results.style.display = 'block';

                btn.textContent = originalText;
                btn.disabled = false;

            }, 800);
        });
    }

    // --- Child Ages Input Toggle ---
    const childSelect = document.getElementById('cts_children');
    if(childSelect) {
        childSelect.addEventListener('change', function() {
            const count = parseInt(this.value);
            const grid = document.getElementById('cts-ages-grid');
            const wrap = document.getElementById('cts-ages-wrap');

            grid.innerHTML = '';
            if(count > 0) {
                wrap.style.display = 'block';
                for(let i=0; i<count; i++) {
                    const input = document.createElement('input');
                    input.type = 'number';
                    input.className = 'cts-input';
                    input.placeholder = 'Age';
                    input.style.margin = '0';
                    input.style.fontSize = '12px';
                    grid.appendChild(input);
                }
            } else {
                wrap.style.display = 'none';
            }
        });
    }
});
