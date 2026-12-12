
// Wait until the page loads
document.addEventListener("DOMContentLoaded", function () {

    // Prevent accidental double form submission
    const forms = document.querySelectorAll(".auth-container form");

    forms.forEach(function (form) {

        form.addEventListener("submit", function () {

            const button = form.querySelector("button[type='submit']");

            if (form.checkValidity() && button) {
                button.disabled = true;
                button.textContent = "Please wait...";
            }

        });

    });

});


// Wait until the page loads
document.addEventListener("DOMContentLoaded", function () {

    // Prevent accidental double form submission
    const forms = document.querySelectorAll(".auth-container form");

    forms.forEach(function (form) {

        form.addEventListener("submit", function () {

            const button = form.querySelector("button[type='submit']");

            if (form.checkValidity() && button) {
                button.disabled = true;
                button.textContent = "Please wait...";
            }

        });

    });

});

/* ==========================================
   MYMANAGER DASHBOARD INTERACTIONS
========================================== */

document.addEventListener("DOMContentLoaded", function () {

    // Mobile sidebar
    const menuToggle = document.getElementById("pmMenuToggle");
    const sidebar = document.getElementById("pmSidebar");
    const overlay = document.getElementById("pmOverlay");

    function closeSidebar() {
        if (sidebar && overlay && menuToggle) {
            sidebar.classList.remove("open");
            overlay.classList.remove("show");
            menuToggle.setAttribute("aria-expanded", "false");
        }
    }

    if (menuToggle && sidebar && overlay) {

        menuToggle.addEventListener("click", function () {

            sidebar.classList.toggle("open");
            overlay.classList.toggle("show");

            const isOpen = sidebar.classList.contains("open");

            menuToggle.setAttribute("aria-expanded", isOpen);

        });

        overlay.addEventListener("click", closeSidebar);

        sidebar.querySelectorAll(".pm-nav-link").forEach(function (link) {
            link.addEventListener("click", closeSidebar);
        });

        window.addEventListener("resize", function () {
            if (window.innerWidth > 760) {
                closeSidebar();
            }
        });

    }

    // Animate dashboard statistics
    const counters = document.querySelectorAll(".pm-counter");

    counters.forEach(function (counter) {

        const target = parseInt(counter.dataset.count, 10) || 0;
        const duration = 900;
        const startTime = performance.now();

        function updateCounter(currentTime) {

            const progress = Math.min(
                (currentTime - startTime) / duration,
                1
            );

            const easedProgress = 1 - Math.pow(1 - progress, 3);

            counter.textContent = Math.floor(
                target * easedProgress
            );

            if (progress < 1) {
                requestAnimationFrame(updateCounter);
            } else {
                counter.textContent = target;
            }

        }

        requestAnimationFrame(updateCounter);

    });

    // Animate task progress bar
    const progressBar = document.querySelector(".pm-progress-fill");

    if (progressBar) {

        const percentage = Math.min(
            100,
            Math.max(0, Number(progressBar.dataset.progress) || 0)
        );

        setTimeout(function () {
            progressBar.style.width = percentage + "%";
        }, 200);

    }

});


/* ==========================================
   MY TASKS - SEARCH, FILTER AND DELETE
========================================== */

document.addEventListener("DOMContentLoaded", function () {

    const searchInput = document.getElementById("taskSearch");
    const filterSelect = document.getElementById("taskFilter");
    const taskCards = document.querySelectorAll(".pm-task-item");
    const noResults = document.getElementById("noTaskResults");

    // Search and filter tasks
    function filterTasks() {

        if (!searchInput || !filterSelect) {
            return;
        }

        const searchText = searchInput.value.toLowerCase().trim();
        const selectedStatus = filterSelect.value;

        let visibleTasks = 0;

        taskCards.forEach(function (card) {

            const taskText = card.textContent.toLowerCase();
            const taskStatus = card.dataset.status;

            const matchesSearch = taskText.includes(searchText);

            const matchesStatus =
                selectedStatus === "all" ||
                taskStatus === selectedStatus;

            const shouldShow = matchesSearch && matchesStatus;

            card.hidden = !shouldShow;

            if (shouldShow) {
                visibleTasks++;
            }

        });

        if (noResults) {
            noResults.hidden = visibleTasks !== 0;
        }

    }

    if (searchInput) {
        searchInput.addEventListener("input", filterTasks);
    }

    if (filterSelect) {
        filterSelect.addEventListener("change", filterTasks);
    }

    // Confirm before deleting a task
    document.querySelectorAll(".pm-delete-form").forEach(function (form) {

        form.addEventListener("submit", function (event) {

            const confirmed = confirm(
                "Are you sure you want to delete this task?"
            );

            if (!confirmed) {
                event.preventDefault();
            }

        });

    });

});
