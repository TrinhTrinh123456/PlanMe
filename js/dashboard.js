
"use strict";

// ==========================================
// PLANME - DASHBOARD
// Lay du lieu that tu PHP API + MySQL
// ==========================================

document.addEventListener("DOMContentLoaded", () => {
    const $ = id => document.getElementById(id);

    const todayCount = $("dash-today-count");
    const pendingCount = $("dash-pending-count");
    const upcomingCount = $("dash-upcoming-count");
    const dateLabel = $("dashboard-today-label");
    const scheduleBox = $("dash-schedule");
    const taskList = $("dash-task-list");
    const deadlineBox = $("dash-deadline-list");

    const required = [
        todayCount, pendingCount, upcomingCount, dateLabel,
        scheduleBox, taskList, deadlineBox
    ];

    if (required.some(element => !element)) {
        console.error("PlanMe: Dashboard thieu phan tu HTML.");
        return;
    }

    const EVENTS_API = "api/su-kien.php";
    const TASKS_API = "api/cong-viec.php";

    let events = [];
    let tasks = [];
    let taskCsrfToken = "";
    let loading = false;
    let savingTask = false;

    // ==========================================
    // 1. HAM HO TRO
    // ==========================================

    function isoDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, "0");
        const day = String(date.getDate()).padStart(2, "0");
        return `${year}-${month}-${day}`;
    }

    function displayDate(value) {
        const parts = String(value).split("-");
        if (parts.length !== 3) return String(value);
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    }

    function daysUntil(dateString, todayString) {
        function toUTC(value) {
            const [year, month, day] = value.split("-").map(Number);
            return Date.UTC(year, month - 1, day);
        }

        return Math.round(
            (toUTC(dateString) - toUTC(todayString)) / 86400000
        );
    }

    function formatNumber(value) {
        return String(value).padStart(2, "0");
    }

    function emptyText(text) {
        const paragraph = document.createElement("p");
        paragraph.className = "dashboard-empty";
        paragraph.textContent = text;
        return paragraph;
    }

    function updateDateLabel(now) {
        dateLabel.textContent =
            `Hôm nay, ${now.toLocaleDateString("vi-VN", {
                weekday: "long",
                day: "2-digit",
                month: "2-digit",
                year: "numeric"
            })}. Cùng xem lịch trình và công việc của bạn nhé.`;
    }

    function showLoading() {
        todayCount.textContent = "…";
        pendingCount.textContent = "…";
        upcomingCount.textContent = "…";

        scheduleBox.replaceChildren(
            emptyText("Đang tải sự kiện từ MySQL...")
        );

        taskList.replaceChildren();

        const li = document.createElement("li");
        li.append(
            emptyText("Đang tải công việc từ MySQL...")
        );
        taskList.append(li);

        deadlineBox.replaceChildren(
            emptyText("Đang tải deadline từ MySQL...")
        );
    }

    function showLoadError(errorMessage) {
        todayCount.textContent = "—";
        pendingCount.textContent = "—";
        upcomingCount.textContent = "—";

        const text =
            `Không tải được dữ liệu: ${errorMessage}`;

        scheduleBox.replaceChildren(emptyText(text));

        taskList.replaceChildren();

        const li = document.createElement("li");
        li.append(emptyText(text));
        taskList.append(li);

        deadlineBox.replaceChildren(emptyText(text));
    }

    // ==========================================
    // 2. GOI API PHP
    // ==========================================

    async function apiRequest(url, body = null) {
        const options = {
            method: body === null ? "GET" : "POST",
            credentials: "same-origin",
            cache: "no-store",
            headers: {
                "Accept": "application/json"
            }
        };

        if (body !== null) {
            options.headers["Content-Type"] =
                "application/json";

            options.body = JSON.stringify(body);
        }

        const response = await fetch(url, options);

        let result;

        try {
            result = await response.json();
        } catch (error) {
            throw new Error(
                "Không thể tải dữ liệu từ máy chủ. Vui lòng thử lại sau."
            );
        }

        if (response.status === 401) {
            window.location.assign("dang-nhap.php");

            throw new Error(
                "Phiên đăng nhập đã hết. Vui lòng đăng nhập lại."
            );
        }

        if (!response.ok || result.ok !== true) {
            throw new Error(
                result.message ||
                `Máy chủ báo lỗi ${response.status}.`
            );
        }

        return result;
    }

    function normalizeEvent(item) {
        return {
            id: String(item.id),
            name: String(item.name || ""),
            date: String(item.date || ""),
            start: String(item.start || "").slice(0, 5),
            end: String(item.end || "").slice(0, 5),
            category: String(item.category || "personal")
        };
    }

    function normalizeTask(item) {
        return {
            id: String(item.id),
            name: String(item.name || ""),
            deadline: String(item.dueDate || ""),
            completed:
                item.completed === true ||
                item.completed === 1 ||
                item.completed === "1"
        };
    }

    // ==========================================
    // 3. HIEN THI LICH TRINH HOM NAY
    // ==========================================

    function renderSchedule(todayEvents) {
        scheduleBox.replaceChildren();

        if (!todayEvents.length) {
            scheduleBox.append(
                emptyText("Hôm nay chưa có sự kiện nào.")
            );
            return;
        }

        const styles = {
            study: "schedule-study",
            work: "schedule-work",
            personal: "schedule-personal",
            deadline: "schedule-deadline"
        };

        todayEvents.slice(0, 5).forEach(item => {
            const row = document.createElement("div");
            row.className = "dashboard-schedule-item";

            const time = document.createElement("time");
            time.dateTime = item.start;
            time.textContent = item.start;

            const detail = document.createElement("div");
            detail.className =
                styles[item.category] || styles.personal;

            const title = document.createElement("strong");
            title.textContent = item.name;

            const hours = document.createElement("small");
            hours.textContent =
                `${item.start} – ${item.end}`;

            detail.append(title, hours);
            row.append(time, detail);
            scheduleBox.append(row);
        });

        if (todayEvents.length > 5) {
            scheduleBox.append(
                emptyText(
                    `Còn ${todayEvents.length - 5} sự kiện khác. ` +
                    `Nhấn “Xem lịch” để xem tất cả.`
                )
            );
        }
    }

    // ==========================================
    // 4. HIEN THI CONG VIEC CAN LAM
    // ==========================================

    function renderTasks(pendingTasks, today) {
        taskList.replaceChildren();

        if (!pendingTasks.length) {
            const li = document.createElement("li");

            li.append(
                emptyText(
                    "Không có công việc chưa hoàn thành."
                )
            );

            taskList.append(li);
            return;
        }

        pendingTasks.slice(0, 5).forEach(task => {
            const li = document.createElement("li");

            const checkbox =
                document.createElement("input");

            checkbox.type = "checkbox";
            checkbox.id = `dash-task-${task.id}`;
            checkbox.dataset.taskId = task.id;
            checkbox.disabled = savingTask;

            checkbox.setAttribute(
                "aria-label",
                `Đánh dấu hoàn thành: ${task.name}`
            );

            const label =
                document.createElement("label");

            label.htmlFor = checkbox.id;

            label.textContent =
                `${task.name} ` +
                `(Hạn: ${displayDate(task.deadline)})`;

            if (task.deadline < today) {
                const overdue =
                    document.createElement("small");

                overdue.className =
                    "dashboard-task-overdue";

                overdue.textContent = " Quá hạn";

                label.append(overdue);
            }

            li.append(checkbox, label);
            taskList.append(li);
        });

        if (pendingTasks.length > 5) {
            const li = document.createElement("li");

            li.textContent =
                `Còn ${pendingTasks.length - 5} công việc khác. ` +
                `Nhấn “Xem tất cả” để theo dõi.`;

            taskList.append(li);
        }
    }

    // ==========================================
    // 5. HIEN THI DEADLINE TRONG 7 NGAY
    // ==========================================

    function renderDeadlines(upcomingTasks, today) {
        deadlineBox.replaceChildren();

        if (!upcomingTasks.length) {
            deadlineBox.append(
                emptyText(
                    "Không có deadline nào trong 7 ngày tới."
                )
            );
            return;
        }

        upcomingTasks.slice(0, 4).forEach(task => {
            const article =
                document.createElement("article");

            article.className =
                "dashboard-deadline-item";

            const badge =
                document.createElement("span");

            badge.className = "deadline-badge";

            const days = daysUntil(
                task.deadline,
                today
            );

            badge.textContent = days === 0
                ? "Hạn hôm nay"
                : `Còn ${days} ngày`;

            const title =
                document.createElement("h3");

            title.textContent = task.name;

            const description =
                document.createElement("p");

            description.textContent =
                `Hạn: ${displayDate(task.deadline)}`;

            article.append(
                badge,
                title,
                description
            );

            deadlineBox.append(article);
        });

        if (upcomingTasks.length > 4) {
            deadlineBox.append(
                emptyText(
                    `Còn ${upcomingTasks.length - 4} deadline khác. ` +
                    `Nhấn “Xem công việc” để xem.`
                )
            );
        }
    }

    // ==========================================
    // 6. CAP NHAT TOAN BO DASHBOARD
    // ==========================================

    function renderDashboard() {
        const now = new Date();
        const today = isoDate(now);

        const lastDay = new Date(
            now.getFullYear(),
            now.getMonth(),
            now.getDate() + 7
        );

        const deadlineLimit = isoDate(lastDay);

        updateDateLabel(now);

        const todayEvents = events
            .filter(item => item.date === today)
            .sort((a, b) =>
                a.start.localeCompare(b.start)
            );

        const pending = tasks
            .filter(item => !item.completed)
            .sort((a, b) =>
                a.deadline.localeCompare(b.deadline)
            );

        const upcoming = pending.filter(item =>
            item.deadline >= today &&
            item.deadline <= deadlineLimit
        );

        todayCount.textContent =
            formatNumber(todayEvents.length);

        pendingCount.textContent =
            formatNumber(pending.length);

        upcomingCount.textContent =
            formatNumber(upcoming.length);

        renderSchedule(todayEvents);
        renderTasks(pending, today);
        renderDeadlines(upcoming, today);
    }

    // ==========================================
    // 7. TAI DU LIEU MOI TU MYSQL
    // ==========================================

    async function loadDashboard() {
        if (loading || savingTask) return;

        loading = true;

        events = [];
        tasks = [];
        taskCsrfToken = "";

        updateDateLabel(new Date());
        showLoading();

        try {
            const [
                eventsResponse,
                tasksResponse
            ] = await Promise.all([
                apiRequest(EVENTS_API),
                apiRequest(TASKS_API)
            ]);

            if (
                !Array.isArray(eventsResponse.events) ||
                !Array.isArray(tasksResponse.tasks) ||
                typeof tasksResponse.csrf_token !== "string" ||
                tasksResponse.csrf_token === ""
            ) {
                throw new Error(
                    "Dữ liệu trả về từ API không hợp lệ."
                );
            }

            events = eventsResponse.events.map(
                normalizeEvent
            );

            tasks = tasksResponse.tasks.map(
                normalizeTask
            );

            taskCsrfToken =
                tasksResponse.csrf_token;

            renderDashboard();

        } catch (error) {
            console.error(
                "PlanMe Dashboard:",
                error
            );

            showLoadError(error.message);

        } finally {
            loading = false;
        }
    }

    // ==========================================
    // 8. HOAN THANH CONG VIEC NGAY TREN DASHBOARD
    // ==========================================

    taskList.addEventListener(
        "change",
        async event => {
            const checkbox = event.target.closest(
                'input[type="checkbox"][data-task-id]'
            );

            if (
                !checkbox ||
                loading ||
                savingTask
            ) {
                return;
            }

            const task = tasks.find(
                item =>
                    item.id === checkbox.dataset.taskId
            );

            if (!task || !taskCsrfToken) {
                checkbox.checked = false;
                return;
            }

            savingTask = true;

            taskList.querySelectorAll(
                'input[type="checkbox"]'
            ).forEach(input => {
                input.disabled = true;
            });

            try {
                await apiRequest(
                    TASKS_API,
                    {
                        action: "toggle",
                        id: task.id,
                        completed: true,
                        csrf_token: taskCsrfToken
                    }
                );

                task.completed = true;
                renderDashboard();

            } catch (error) {
                console.error(
                    "PlanMe: Khong the danh dau hoan thanh:",
                    error
                );

                checkbox.checked = false;

                alert(
                    "Không thể lưu trạng thái công việc vào MySQL: " +
                    error.message
                );

            } finally {
                savingTask = false;

                taskList.querySelectorAll(
                    'input[type="checkbox"]'
                ).forEach(input => {
                    input.disabled = false;
                });
            }
        }
    );

    // ==========================================
    // 9. CAP NHAT KHI QUAY LAI DASHBOARD
    // ==========================================

    window.addEventListener(
        "pageshow",
        () => {
            if (
                document.visibilityState === "visible"
            ) {
                loadDashboard();
            }
        }
    );

    window.addEventListener(
        "focus",
        loadDashboard
    );

    // Tai du lieu khi mo Dashboard
    loadDashboard();
});
