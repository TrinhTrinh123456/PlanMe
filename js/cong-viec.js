
"use strict";

// ==========================================
// PLANME - CONG VIEC & DEADLINE
// PHP + MYSQL + PDO API
// ==========================================

document.addEventListener("DOMContentLoaded", function () {
    if (!document.querySelector(".tasks-page")) return;

    const $ = id => document.getElementById(id);

    // ==========================================
    // 1. LAY CAC PHAN TU HTML
    // ==========================================

    const form = $("tasks-add-form");
    const list = $("tasks-list");
    const filterForm = $("tasks-filter-form");
    const searchInput = $("tim-cong-viec");
    const statusFilter = $("loc-trang-thai");

    const nameInput = $("ten-cong-viec");
    const deadlineInput = $("deadline");
    const descriptionInput = $("mo-ta-cong-viec");

    const editingId = $("editing-task-id");
    const formTitle = $("task-form-title");
    const formDescription = $("task-form-description");
    const submitButton = $("task-submit-btn");
    const resetButton = $("task-reset-btn");
    const message = $("task-form-message");

    const totalCount = $("tasks-total");
    const doneCount = $("tasks-done");
    const pendingCount = $("tasks-pending");

    const required = [
        form, list, filterForm, searchInput, statusFilter,
        nameInput, deadlineInput, descriptionInput,
        editingId, formTitle, formDescription,
        submitButton, resetButton, message,
        totalCount, doneCount, pendingCount
    ];

    if (required.some(element => !element)) {
        console.error(
            "PlanMe: Trang Công việc thiếu phần tử HTML."
        );
        return;
    }

    // ==========================================
    // 2. DU LIEU VA KET NOI API
    // ==========================================

    const API_URL = "api/cong-viec.php";

    let tasks = [];
    let csrfToken = "";
    let ready = false;
    let busy = false;
    let loadError = "";

    // ==========================================
    // 3. HAM HO TRO
    // ==========================================

    function showMessage(text, type = "success") {
        message.textContent = text;
        message.dataset.type = type;
    }

    function escapeHTML(value) {
        const replacements = {
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#39;"
        };

        return String(value ?? "").replace(
            /[&<>"']/g,
            char => replacements[char]
        );
    }

    function normalizeText(value) {
        return String(value ?? "")
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .replace(/đ/g, "d")
            .replace(/Đ/g, "D")
            .toLowerCase()
            .trim();
    }

    function validDate(value) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) {
            return false;
        }

        const [year, month, day] =
            value.split("-").map(Number);

        const date = new Date(year, month - 1, day);

        return (
            date.getFullYear() === year &&
            date.getMonth() === month - 1 &&
            date.getDate() === day
        );
    }

    function formatDate(value) {
        if (!validDate(value)) return value;

        const [year, month, day] = value.split("-");

        return `${day}/${month}/${year}`;
    }

    function todayString() {
        const now = new Date();

        const year = now.getFullYear();

        const month = String(
            now.getMonth() + 1
        ).padStart(2, "0");

        const day = String(
            now.getDate()
        ).padStart(2, "0");

        return `${year}-${month}-${day}`;
    }

    function setBusy(value) {
        busy = value;

        submitButton.disabled = busy || !ready;
        resetButton.disabled = busy;

        list.querySelectorAll(
            "button[data-task-action]"
        ).forEach(button => {
            button.disabled = busy || !ready;
        });
    }

    // ==========================================
    // 4. GOI API PHP
    // ==========================================

    async function apiRequest(method, payload = null) {
        const options = {
            method: method,
            credentials: "same-origin",
            cache: "no-store",
            headers: {
                "Accept": "application/json"
            }
        };

        if (payload !== null) {
            options.headers["Content-Type"] =
                "application/json";

            options.body = JSON.stringify({
                ...payload,
                csrf_token: csrfToken
            });
        }

        const response = await fetch(
            API_URL,
            options
        );

        let result;

        try {
            result = await response.json();
        } catch (error) {
            throw new Error(
                    "Không thể tải dữ liệu từ máy chủ. " +
                    "Vui lòng thử lại sau."
            );
        }

        if (
            !response.ok ||
            result.ok !== true
        ) {
            throw new Error(
                result.message ||
                `Máy chủ báo lỗi ${response.status}.`
            );
        }

        return result;
    }

    // ==========================================
    // 5. CHUYEN DU LIEU API THANH DU LIEU JS
    // ==========================================

    function normalizeTask(item) {
        return {
            id: String(item.id),

            name: String(
                item.name || ""
            ),

            deadline: String(
                item.dueDate || ""
            ),

            description: String(
                item.description || ""
            ),

            completed:
                item.completed === true ||
                item.completed === 1 ||
                item.completed === "1",

            icon: "📝"
        };
    }

    // ==========================================
    // 6. TAI CONG VIEC TU MYSQL
    // ==========================================

    async function loadTasks() {
        ready = false;
        loadError = "";

        renderAll();

        showMessage(
            "Đang tải công việc..."
        );

        try {
            const result = await apiRequest("GET");

            if (
                !Array.isArray(result.tasks) ||
                typeof result.csrf_token !== "string" ||
                result.csrf_token === ""
            ) {
                throw new Error(
                    "Không thể tải công việc. Vui lòng thử lại."
                );
            }

            csrfToken = result.csrf_token;

            tasks = result.tasks.map(
                normalizeTask
            );

            ready = true;

            renderAll();
            showMessage("");

        } catch (error) {
            console.error(
                "PlanMe không tải được công việc:",
                error
            );

            tasks = [];
            ready = false;
            loadError = error.message;

            renderAll();

            showMessage(
                "Không thể tải công việc: " +
                error.message,
                "error"
            );
        }
    }

    // ==========================================
    // 7. THONG KE CONG VIEC
    // ==========================================

    function updateStats() {
        const done = tasks.filter(
            task => task.completed
        ).length;

        const twoDigits = number =>
            String(number).padStart(2, "0");

        totalCount.textContent =
            twoDigits(tasks.length);

        doneCount.textContent =
            twoDigits(done);

        pendingCount.textContent =
            twoDigits(tasks.length - done);
    }

    // ==========================================
    // 8. TIM KIEM VA LOC
    // ==========================================

    function getFilteredTasks() {
        const keyword = normalizeText(
            searchInput.value
        );

        const status = statusFilter.value;

        return tasks.filter(task => {
            const matchesName = normalizeText(
                task.name
            ).includes(keyword);

            const matchesStatus =
                status === "tat-ca" ||
                (
                    status === "da-hoan-thanh" &&
                    task.completed
                ) ||
                (
                    status === "chua-hoan-thanh" &&
                    !task.completed
                );

            return matchesName && matchesStatus;

        }).sort((a, b) =>
            Number(a.completed) - Number(b.completed) ||
            a.deadline.localeCompare(b.deadline) ||
            a.name.localeCompare(b.name, "vi")
        );
    }

    // ==========================================
    // 9. HIEN THI CONG VIEC
    // ==========================================

    function renderTasks() {
        if (!ready) {
            const text = loadError
                ? "Không tải được công việc: " + loadError
                : "Đang tải công việc...";

            list.innerHTML = `
                <p class="tasks-empty">
                    ${escapeHTML(text)}
                </p>
            `;

            return;
        }

        const visible = getFilteredTasks();

        if (visible.length === 0) {
            const text = tasks.length === 0
                ? "Bạn chưa có công việc nào. Hãy thêm công việc mới ở phía dưới."
                : "Không tìm thấy công việc phù hợp với bộ lọc.";

            list.innerHTML = `
                <p class="tasks-empty">
                    ${text}
                </p>
            `;

            return;
        }

        const today = todayString();

        list.innerHTML = visible.map(task => {
            const overdue =
                !task.completed &&
                task.deadline < today;

            const statusClass = task.completed
                ? "task-status-done"
                : "task-status-pending";

            const statusText = task.completed
                ? "Đã hoàn thành"
                : "Chưa hoàn thành";

            const actionText = task.completed
                ? "Chưa hoàn thành"
                : "Hoàn thành";

            const disabled = busy
                ? "disabled"
                : "";

            return `
                <article class="task-item
                    ${task.completed ? "task-completed" : ""}">

                    <div class="task-item-main">

                        <span
                            class="task-item-icon"
                            aria-hidden="true">
                            <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h8l4 4v14H6zM14 3v5h4M9 12h6m-6 4h6"/></svg>
                        </span>

                        <div>
                            <h3>
                                ${escapeHTML(task.name)}
                            </h3>

                            ${task.description
                                ? `<p>${escapeHTML(task.description)}</p>`
                                : ""
                            }

                            <small>
                                <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18M8 15h2m4 0h2"/></svg> Deadline:

                                <time datetime="${escapeHTML(task.deadline)}">
                                    ${formatDate(task.deadline)}
                                </time>
                            </small>

                            ${overdue
                                ? `
                                    <div class="task-overdue">
                                        <small>
                                            <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 10 18H2zM12 9v5m0 3v.1"/></svg> Đã quá hạn
                                        </small>
                                    </div>
                                  `
                                : ""
                            }
                        </div>

                    </div>

                    <div class="task-item-right">

                        <span class="task-status ${statusClass}">
                            ${statusText}
                        </span>

                        <div class="task-actions">

                            <button
                                type="button"
                                class="task-action"
                                data-task-action="toggle"
                                data-task-id="${escapeHTML(task.id)}"
                                ${disabled}>
                                ${task.completed ? `<svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10h11a6 6 0 0 1 0 12M3 10l6-6m-6 6 6 6"/></svg>` : `<svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>`} ${actionText}
                            </button>

                            <button
                                type="button"
                                class="task-action"
                                data-task-action="edit"
                                data-task-id="${escapeHTML(task.id)}"
                                ${disabled}>
                                <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m4 16 12-12a2 2 0 0 1 3 0l1 1a2 2 0 0 1 0 3L8 20l-5 1zM14 6l4 4"/></svg> Sửa
                            </button>

                            <button
                                type="button"
                                class="task-action task-action-delete"
                                data-task-action="delete"
                                data-task-id="${escapeHTML(task.id)}"
                                ${disabled}>
                                <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7m4-7v7"/></svg> Xóa
                            </button>

                        </div>

                    </div>

                </article>
            `;

        }).join("");
    }

    function renderAll() {
        updateStats();
        renderTasks();
        setBusy(busy);
    }

    // ==========================================
    // 10. DAT LAI FORM
    // ==========================================

    function resetForm() {
        form.reset();

        editingId.value = "";

        formTitle.textContent =
            "Thêm công việc mới";

        formDescription.textContent =
            "Nhập thông tin công việc bạn muốn theo dõi.";

        submitButton.textContent =
            "+ Thêm công việc";

        resetButton.textContent =
            "Nhập lại";
    }

    // ==========================================
    // 11. MO FORM CHINH SUA
    // ==========================================

    function editTask(task) {
        if (busy || !ready) return;

        editingId.value = task.id;

        nameInput.value = task.name;
        deadlineInput.value = task.deadline;

        descriptionInput.value =
            task.description || "";

        formTitle.textContent =
            "Chỉnh sửa công việc";

        formDescription.textContent =
            "Cập nhật thông tin cho công việc đã chọn.";

        submitButton.textContent =
            "Lưu thay đổi";

        resetButton.textContent =
            "Hủy chỉnh sửa";

        showMessage(
            `Đang chỉnh sửa: ${task.name}`
        );

        const section = $("them-cong-viec");

        if (section) {
            section.scrollIntoView({
                behavior: "smooth",
                block: "start"
            });
        }

        nameInput.focus({
            preventScroll: true
        });
    }

    // ==========================================
    // 12. THEM / SUA CONG VIEC TRONG MYSQL
    // ==========================================

    form.addEventListener("submit", async function (event) {
        event.preventDefault();

        if (!ready || busy) {
            showMessage(
                "Chưa tải được dữ liệu. Vui lòng thử lại.",
                "error"
            );
            return;
        }

        const name = nameInput.value.trim();
        const deadline = deadlineInput.value;

        const description =
            descriptionInput.value.trim();

        if (
            name.length < 3 ||
            name.length > 100
        ) {
            showMessage(
                "Tên công việc phải có từ 3 đến 100 ký tự.",
                "error"
            );
            return;
        }

        if (!validDate(deadline)) {
            showMessage(
                "Vui lòng chọn một ngày deadline hợp lệ.",
                "error"
            );
            return;
        }

        const id = editingId.value;
        const isEditing = id !== "";

        const previousTask = isEditing
            ? tasks.find(task => task.id === id)
            : null;

        if (isEditing && !previousTask) {
            showMessage(
                "Không tìm thấy công việc cần chỉnh sửa.",
                "error"
            );
            return;
        }

        setBusy(true);

        showMessage(
            "Đang lưu công việc..."
        );

        try {
            const result = await apiRequest(
                "POST",
                {
                    action: isEditing
                        ? "update"
                        : "create",

                    ...(isEditing ? { id } : {}),

                    name,
                    dueDate: deadline,
                    description
                }
            );

            if (
                !result.task ||
                !result.task.id
            ) {
                throw new Error(
                    "Không thể xác nhận công việc đã lưu. Vui lòng tải lại trang."
                );
            }

            const saved = {
                id: String(result.task.id),
                name,
                deadline,
                description,

                completed: isEditing
                    ? previousTask.completed
                    : false,

                icon: isEditing
                    ? previousTask.icon
                    : "📝"
            };

            if (isEditing) {
                tasks = tasks.map(task =>
                    task.id === id
                        ? saved
                        : task
                );
            } else {
                tasks.push(saved);
            }

            resetForm();
            renderAll();

            showMessage(
                isEditing
                    ? "Cập nhật công việc thành công!"
                    : "Thêm công việc thành công!"
            );

            const section =
                $("danh-sach-cong-viec");

            if (section) {
                section.scrollIntoView({
                    behavior: "smooth",
                    block: "start"
                });
            }

        } catch (error) {
            console.error(
                "Lỗi lưu công việc:",
                error
            );

            showMessage(
                "Không thể lưu: " + error.message,
                "error"
            );

        } finally {
            setBusy(false);
        }
    });

    // ==========================================
    // 13. NHAP LAI / HUY CHINH SUA
    // ==========================================

    resetButton.addEventListener(
        "click",
        function () {
            if (busy) return;

            resetForm();
            showMessage("");
        }
    );

    // ==========================================
    // 14. HOAN THANH / SUA / XOA
    // ==========================================

    list.addEventListener("click", async function (event) {
        const button = event.target.closest(
            "button[data-task-action]"
        );

        if (
            !button ||
            !list.contains(button) ||
            busy ||
            !ready
        ) {
            return;
        }

        const task = tasks.find(
            item =>
                item.id === button.dataset.taskId
        );

        if (!task) return;

        const action =
            button.dataset.taskAction;

        // SUA
        if (action === "edit") {
            editTask(task);
            return;
        }

        // XAC NHAN XOA
        if (
            action === "delete" &&
            !window.confirm(
                `Bạn có chắc muốn xóa công việc "${task.name}" không?`
            )
        ) {
            return;
        }

        if (
            action !== "toggle" &&
            action !== "delete"
        ) {
            return;
        }

        setBusy(true);

        showMessage(
            action === "delete"
                ? "Đang xóa công việc..."
                : "Đang cập nhật trạng thái..."
        );

        try {
            // DANH DAU HOAN THANH
            if (action === "toggle") {
                const nextCompleted =
                    !task.completed;

                const result = await apiRequest(
                    "POST",
                    {
                        action: "toggle",
                        id: task.id,
                        completed: nextCompleted
                    }
                );

                task.completed =
                    result.completed === true;

                renderAll();

                showMessage(
                    task.completed
                        ? "Đã đánh dấu hoàn thành!"
                        : "Đã chuyển về chưa hoàn thành!"
                );

            } else {
                // XOA CONG VIEC
                await apiRequest(
                    "POST",
                    {
                        action: "delete",
                        id: task.id
                    }
                );

                tasks = tasks.filter(
                    item => item.id !== task.id
                );

                if (
                    editingId.value === task.id
                ) {
                    resetForm();
                }

                renderAll();

                showMessage(
                    "Xóa công việc thành công!"
                );
            }

        } catch (error) {
            console.error(
                "Lỗi xử lý công việc:",
                error
            );

            showMessage(
                "Thao tác thất bại: " +
                error.message,
                "error"
            );

        } finally {
            setBusy(false);
        }
    });

    // ==========================================
    // 15. TIM KIEM VA LOC TRANG THAI
    // ==========================================

    filterForm.addEventListener(
        "submit",
        function (event) {
            event.preventDefault();

            renderTasks();
            setBusy(busy);
        }
    );

    searchInput.addEventListener(
        "input",
        function () {
            renderTasks();
            setBusy(busy);
        }
    );

    statusFilter.addEventListener(
        "change",
        function () {
            renderTasks();
            setBusy(busy);
        }
    );

    // ==========================================
    // 16. KHOI TAO
    // ==========================================

    loadTasks();
});
