
"use strict";

// ==========================================
// PLANME - PHẦN 4.5
// QUẢN LÝ CÔNG VIỆC VÀ DEADLINE
// ==========================================

document.addEventListener("DOMContentLoaded", function () {

    if (!document.querySelector(".tasks-page")) return;

    const $ = id => document.getElementById(id);

    // ==========================================
    // 1. LẤY PHẦN TỬ HTML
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

    const requiredElements = [
        form, list, filterForm,
        searchInput, statusFilter,
        nameInput, deadlineInput, descriptionInput,
        editingId, formTitle, formDescription,
        submitButton, resetButton, message,
        totalCount, doneCount, pendingCount
    ];

    if (requiredElements.some(element => !element)) {
        console.error(
            "PlanMe: Thiếu phần tử HTML của trang Công việc."
        );
        return;
    }

    // ==========================================
    // 2. DỮ LIỆU CÔNG VIỆC
    // ==========================================

    const STORAGE_KEY = "planme_tasks_v1";

    // Giữ lại 5 công việc mẫu từ giao diện cũ.
    // Chỉ sử dụng khi chưa có dữ liệu localStorage.

    const sampleTasks = [
        {
            id: "sample-task-1",
            name: "Hoàn thành báo cáo đồ án",
            deadline: "2026-10-16",
            description:
                "Hoàn thiện nội dung báo cáo dự án website PlanMe.",
            completed: false,
            icon: "📝"
        },
        {
            id: "sample-task-2",
            name: "Ôn tập tiếng Nhật",
            deadline: "2026-10-18",
            description:
                "Ôn tập từ vựng và ngữ pháp đã học trong tuần.",
            completed: false,
            icon: "📚"
        },
        {
            id: "sample-task-3",
            name: "Chuẩn bị bài thuyết trình",
            deadline: "2026-10-20",
            description:
                "Chuẩn bị nội dung và tài liệu thuyết trình.",
            completed: false,
            icon: "🎤"
        },
        {
            id: "sample-task-4",
            name: "Làm bài tập HTML5",
            deadline: "2026-10-14",
            description: "",
            completed: true,
            icon: "💻"
        },
        {
            id: "sample-task-5",
            name: "Lập kế hoạch học tập",
            deadline: "2026-10-12",
            description: "",
            completed: true,
            icon: "📖"
        }
    ];

    // ==========================================
    // 3. ĐỌC DỮ LIỆU LOCALSTORAGE
    // ==========================================

    function readTasks() {
        try {
            const stored = localStorage.getItem(STORAGE_KEY);

            if (stored === null) {
                return sampleTasks.map(
                    task => ({ ...task })
                );
            }

            const parsed = JSON.parse(stored);

            if (!Array.isArray(parsed)) {
                throw new Error(
                    "Dữ liệu không phải danh sách."
                );
            }

            return parsed.filter(task =>
                task &&
                typeof task.id === "string" &&
                typeof task.name === "string" &&
                typeof task.deadline === "string" &&
                typeof task.completed === "boolean"
            );

        } catch (error) {
            console.error(
                "Không đọc được danh sách công việc:",
                error
            );

            showMessage(
                "Dữ liệu đã lưu không hợp lệ; đang hiển thị công việc mẫu.",
                "error"
            );

            return sampleTasks.map(
                task => ({ ...task })
            );
        }
    }

    let tasks = readTasks();

    // ==========================================
    // 4. LƯU DỮ LIỆU
    // ==========================================

    function persist(nextTasks) {
        try {
            localStorage.setItem(
                STORAGE_KEY,
                JSON.stringify(nextTasks)
            );

            tasks = nextTasks;

            renderAll();
            return true;

        } catch (error) {
            console.error(
                "Không lưu được công việc:",
                error
            );

            showMessage(
                "Không thể lưu. Hãy kiểm tra dung lượng lưu trữ của trình duyệt.",
                "error"
            );

            return false;
        }
    }

    // ==========================================
    // 5. CÁC HÀM HỖ TRỢ
    // ==========================================

    function showMessage(text, type = "success") {
        message.textContent = text;
        message.dataset.type = type;
    }

    function escapeHTML(text) {
        const replacements = {
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#39;"
        };

        return String(text ?? "").replace(
            /[&<>"']/g,
            character => replacements[character]
        );
    }

    function normalizeText(text) {
        return String(text ?? "")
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
        if (!validDate(value)) {
            return value;
        }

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

    function makeId() {
        if (
            typeof crypto !== "undefined" &&
            typeof crypto.randomUUID === "function"
        ) {
            return crypto.randomUUID();
        }

        return (
            "task-" +
            Date.now() +
            "-" +
            Math.random().toString(36).slice(2)
        );
    }

    // ==========================================
    // 6. THỐNG KÊ CÔNG VIỆC
    // ==========================================

    function updateStats() {
        const completed = tasks.filter(
            task => task.completed
        ).length;

        const format = value =>
            String(value).padStart(2, "0");

        totalCount.textContent = format(tasks.length);

        doneCount.textContent = format(completed);

        pendingCount.textContent = format(
            tasks.length - completed
        );
    }

    // ==========================================
    // 7. TÌM KIẾM VÀ LỌC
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
    // 8. HIỂN THỊ DANH SÁCH CÔNG VIỆC
    // ==========================================

    function renderTasks() {
        const visibleTasks = getFilteredTasks();

        if (visibleTasks.length === 0) {
            const emptyText = tasks.length === 0
                ? "Bạn chưa có công việc nào. Hãy thêm công việc mới ở phía dưới."
                : "Không tìm thấy công việc phù hợp với bộ lọc.";

            list.innerHTML = `
                <p class="tasks-empty">
                    ${emptyText}
                </p>
            `;

            return;
        }

        const today = todayString();

        list.innerHTML = visibleTasks.map(task => {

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
                ? "↩ Chưa hoàn thành"
                : "✓ Hoàn thành";

            return `
                <article class="task-item
                    ${task.completed ? "task-completed" : ""}">

                    <div class="task-item-main">

                        <span class="task-item-icon"
                              aria-hidden="true">
                            ${escapeHTML(task.icon || "📝")}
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
                                📅 Deadline:
                                <time datetime="${escapeHTML(task.deadline)}">
                                    ${formatDate(task.deadline)}
                                </time>
                            </small>

                            ${overdue
                                ? `<div class="task-overdue">
                                       <small>⚠ Đã quá hạn</small>
                                   </div>`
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
                                data-task-id="${escapeHTML(task.id)}">
                                ${actionText}
                            </button>

                            <button
                                type="button"
                                class="task-action"
                                data-task-action="edit"
                                data-task-id="${escapeHTML(task.id)}">
                                ✏️ Sửa
                            </button>

                            <button
                                type="button"
                                class="task-action task-action-delete"
                                data-task-action="delete"
                                data-task-id="${escapeHTML(task.id)}">
                                🗑 Xóa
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
    }

    // ==========================================
    // 9. ĐẶT LẠI FORM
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
    // 10. MỞ FORM CHỈNH SỬA
    // ==========================================

    function editTask(task) {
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

        $("them-cong-viec").scrollIntoView({
            behavior: "smooth",
            block: "start"
        });

        nameInput.focus({
            preventScroll: true
        });
    }

    // ==========================================
    // 11. THÊM / CẬP NHẬT CÔNG VIỆC
    // ==========================================

    form.addEventListener("submit", function (event) {
        event.preventDefault();

        const name = nameInput.value.trim();
        const deadline = deadlineInput.value;

        const description =
            descriptionInput.value.trim();

        if (name.length < 3 || name.length > 100) {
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

        let nextTasks;

        if (isEditing) {

            if (!tasks.some(task => task.id === id)) {
                showMessage(
                    "Không tìm thấy công việc cần chỉnh sửa.",
                    "error"
                );
                return;
            }

            nextTasks = tasks.map(task =>
                task.id === id
                    ? {
                        ...task,
                        name,
                        deadline,
                        description
                    }
                    : task
            );

        } else {

            nextTasks = [
                ...tasks,
                {
                    id: makeId(),
                    name,
                    deadline,
                    description,
                    completed: false,
                    icon: "📝"
                }
            ];
        }

        if (!persist(nextTasks)) {
            return;
        }

        resetForm();

        showMessage(
            isEditing
                ? "Đã cập nhật công việc thành công!"
                : "Đã thêm công việc thành công!"
        );

        $("danh-sach-cong-viec").scrollIntoView({
            behavior: "smooth",
            block: "start"
        });
    });

    // ==========================================
    // 12. NHẬP LẠI / HỦY CHỈNH SỬA
    // ==========================================

    resetButton.addEventListener("click", function () {
        resetForm();
        showMessage("");
    });

    // ==========================================
    // 13. HOÀN THÀNH / SỬA / XÓA
    // ==========================================

    list.addEventListener("click", function (event) {

        const button = event.target.closest(
            "button[data-task-action]"
        );

        if (!button || !list.contains(button)) {
            return;
        }

        const task = tasks.find(
            item => item.id === button.dataset.taskId
        );

        if (!task) return;

        const action = button.dataset.taskAction;

        // CHỈNH SỬA
        if (action === "edit") {
            editTask(task);
            return;
        }

        // ĐÁNH DẤU HOÀN THÀNH / CHƯA HOÀN THÀNH
        if (action === "toggle") {

            const nextTasks = tasks.map(item =>
                item.id === task.id
                    ? {
                        ...item,
                        completed: !item.completed
                    }
                    : item
            );

            if (persist(nextTasks)) {
                showMessage(
                    task.completed
                        ? "Đã chuyển về Chưa hoàn thành."
                        : "Đã đánh dấu hoàn thành."
                );
            }

            return;
        }

        // XÓA CÔNG VIỆC
        if (action === "delete") {

            const confirmed = window.confirm(
                `Bạn có chắc muốn xóa công việc "${task.name}" không?`
            );

            if (!confirmed) return;

            const nextTasks = tasks.filter(
                item => item.id !== task.id
            );

            if (persist(nextTasks)) {

                if (editingId.value === task.id) {
                    resetForm();
                }

                showMessage(
                    "Đã xóa công việc thành công!"
                );
            }
        }
    });

    // ==========================================
    // 14. TÌM KIẾM VÀ LỌC TRẠNG THÁI
    // ==========================================

    filterForm.addEventListener("submit", function (event) {
        event.preventDefault();
        renderTasks();
    });

    searchInput.addEventListener(
        "input",
        renderTasks
    );

    statusFilter.addEventListener(
        "change",
        renderTasks
    );

    // ==========================================
    // 15. KHỞI TẠO GIAO DIỆN
    // ==========================================

    renderAll();

});
