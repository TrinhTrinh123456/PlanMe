
"use strict";

// ==========================================
// PLANME - DASHBOARD DỮ LIỆU ĐỘNG
// PHẦN 4.6 - JAVASCRIPT
// ==========================================

document.addEventListener("DOMContentLoaded", function () {

    // ==========================================
    // 1. LẤY PHẦN TỬ HTML
    // ==========================================

    const $ = id => document.getElementById(id);

    const todayCount = $("dash-today-count");
    const pendingCount = $("dash-pending-count");
    const upcomingCount = $("dash-upcoming-count");

    const dateLabel = $("dashboard-today-label");

    const scheduleBox = $("dash-schedule");
    const taskList = $("dash-task-list");
    const deadlineBox = $("dash-deadline-list");

    const required = [
        todayCount,
        pendingCount,
        upcomingCount,
        dateLabel,
        scheduleBox,
        taskList,
        deadlineBox
    ];

    if (required.some(element => !element)) {
        console.error(
            "PlanMe: Thiếu phần tử cần thiết của Dashboard."
        );
        return;
    }

    // ==========================================
    // 2. KHÓA LƯU TRỮ
    // Dùng chung với main.js và cong-viec.js
    // ==========================================

    const EVENTS_KEY = "planme_events_v1";
    const TASKS_KEY = "planme_tasks_v1";

    // ==========================================
    // 3. SỰ KIỆN MẪU
    // Dùng khi chưa có localStorage
    // ==========================================

    const sampleEvents = [
        {
            id: "sample-1",
            name: "Học trên lớp",
            date: "2026-10-12",
            start: "08:00",
            end: "09:00",
            category: "study"
        },
        {
            id: "sample-2",
            name: "Làm bài tập",
            date: "2026-10-13",
            start: "14:00",
            end: "15:00",
            category: "work"
        },
        {
            id: "sample-3",
            name: "Học lập trình Web",
            date: "2026-10-14",
            start: "08:00",
            end: "10:00",
            category: "study"
        },
        {
            id: "sample-4",
            name: "Họp nhóm đồ án",
            date: "2026-10-14",
            start: "14:00",
            end: "15:30",
            category: "work"
        },
        {
            id: "sample-5",
            name: "Ôn tiếng Nhật",
            date: "2026-10-14",
            start: "19:00",
            end: "20:00",
            category: "study"
        },
        {
            id: "sample-6",
            name: "Việc cá nhân",
            date: "2026-10-16",
            start: "09:00",
            end: "10:00",
            category: "personal"
        },
        {
            id: "sample-7",
            name: "Deadline báo cáo",
            date: "2026-10-16",
            start: "17:00",
            end: "18:00",
            category: "deadline"
        }
    ];

    // ==========================================
    // 4. CÔNG VIỆC MẪU
    // Dùng khi chưa có localStorage
    // ==========================================

    const sampleTasks = [
        {
            id: "sample-task-1",
            name: "Hoàn thành báo cáo đồ án",
            deadline: "2026-10-16",
            completed: false
        },
        {
            id: "sample-task-2",
            name: "Ôn tập tiếng Nhật",
            deadline: "2026-10-18",
            completed: false
        },
        {
            id: "sample-task-3",
            name: "Chuẩn bị bài thuyết trình",
            deadline: "2026-10-20",
            completed: false
        },
        {
            id: "sample-task-4",
            name: "Làm bài tập HTML5",
            deadline: "2026-10-14",
            completed: true
        },
        {
            id: "sample-task-5",
            name: "Lập kế hoạch học tập",
            deadline: "2026-10-12",
            completed: true
        }
    ];

    // ==========================================
    // 5. ĐỌC LOCALSTORAGE
    // ==========================================

    function readList(key, defaults) {
        try {
            const raw = localStorage.getItem(key);

            if (raw === null) {
                return defaults.map(item => ({ ...item }));
            }

            const value = JSON.parse(raw);

            return Array.isArray(value) ? value : [];

        } catch (error) {
            console.error(
                `PlanMe: Không đọc được ${key}:`,
                error
            );

            return [];
        }
    }

    // ==========================================
    // 6. HÀM XỬ LÝ NGÀY THÁNG
    // ==========================================

    function isoDate(date) {
        const year = date.getFullYear();

        const month = String(
            date.getMonth() + 1
        ).padStart(2, "0");

        const day = String(
            date.getDate()
        ).padStart(2, "0");

        return `${year}-${month}-${day}`;
    }

    function displayDate(value) {
        const parts = String(value).split("-");

        if (parts.length !== 3) {
            return String(value);
        }

        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    }

    function daysUntil(dateString, todayString) {
        const dayUTC = value => {
            const [year, month, day] =
                value.split("-").map(Number);

            return Date.UTC(year, month - 1, day);
        };

        return Math.round(
            (
                dayUTC(dateString) -
                dayUTC(todayString)
            ) / 86400000
        );
    }

    // ==========================================
    // 7. THÔNG BÁO DANH SÁCH TRỐNG
    // ==========================================

    function emptyText(message) {
        const p = document.createElement("p");

        p.className = "dashboard-empty";
        p.textContent = message;

        return p;
    }

    // ==========================================
    // 8. ĐỌC DỮ LIỆU SỰ KIỆN VÀ CÔNG VIỆC
    // ==========================================

    function readData() {
        const events = readList(
            EVENTS_KEY,
            sampleEvents
        ).filter(item =>
            item &&
            typeof item.name === "string" &&
            /^\d{4}-\d{2}-\d{2}$/.test(item.date) &&
            /^\d{2}:\d{2}$/.test(item.start) &&
            /^\d{2}:\d{2}$/.test(item.end)
        );

        const tasks = readList(
            TASKS_KEY,
            sampleTasks
        ).filter(item =>
            item &&
            typeof item.id === "string" &&
            typeof item.name === "string" &&
            /^\d{4}-\d{2}-\d{2}$/.test(item.deadline) &&
            typeof item.completed === "boolean"
        );

        return { events, tasks };
    }

    // ==========================================
    // 9. HIỂN THỊ LỊCH TRÌNH HÔM NAY
    // ==========================================

    function renderSchedule(events) {
        scheduleBox.replaceChildren();

        if (!events.length) {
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

        events.slice(0, 5).forEach(item => {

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

        if (events.length > 5) {
            scheduleBox.append(
                emptyText(
                    `Còn ${events.length - 5} sự kiện khác. ` +
                    `Nhấn “Xem lịch” để xem tất cả.`
                )
            );
        }
    }

    // ==========================================
    // 10. HIỂN THỊ CÔNG VIỆC CẦN LÀM
    // ==========================================

    function renderTasks(tasks, today) {
        taskList.replaceChildren();

        if (!tasks.length) {
            const li = document.createElement("li");

            li.append(
                emptyText(
                    "Không có công việc chưa hoàn thành."
                )
            );

            taskList.append(li);
            return;
        }

        tasks.slice(0, 5).forEach(task => {

            const li = document.createElement("li");

            const checkbox =
                document.createElement("input");

            checkbox.type = "checkbox";
            checkbox.dataset.taskId = task.id;
            checkbox.id = `dash-task-${task.id}`;

            checkbox.setAttribute(
                "aria-label",
                `Đánh dấu hoàn thành: ${task.name}`
            );

            const label = document.createElement("label");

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

        if (tasks.length > 5) {
            const li = document.createElement("li");

            li.textContent =
                `Còn ${tasks.length - 5} công việc khác. ` +
                `Nhấn “Xem tất cả” để theo dõi.`;

            taskList.append(li);
        }
    }

    // ==========================================
    // 11. HIỂN THỊ DEADLINE SẮP TỚI
    // ==========================================

    function renderDeadlines(tasks, today) {
        deadlineBox.replaceChildren();

        if (!tasks.length) {
            deadlineBox.append(
                emptyText(
                    "Không có deadline nào trong 7 ngày tới."
                )
            );
            return;
        }

        tasks.slice(0, 4).forEach(task => {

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

            const p = document.createElement("p");

            p.textContent =
                `Hạn: ${displayDate(task.deadline)}`;

            article.append(badge, title, p);

            deadlineBox.append(article);
        });

        if (tasks.length > 4) {
            deadlineBox.append(
                emptyText(
                    `Còn ${tasks.length - 4} deadline khác. ` +
                    `Nhấn “Xem công việc” để xem.`
                )
            );
        }
    }

    // ==========================================
    // 12. CẬP NHẬT TOÀN BỘ DASHBOARD
    // ==========================================

    function render() {

        const now = new Date();

        const today = isoDate(now);

        const maxDate = new Date(
            now.getFullYear(),
            now.getMonth(),
            now.getDate() + 7
        );

        const { events, tasks } = readData();

        // Sự kiện diễn ra hôm nay
        const todayEvents = events
            .filter(item => item.date === today)
            .sort((a, b) =>
                a.start.localeCompare(b.start)
            );

        // Công việc chưa hoàn thành
        const pending = tasks
            .filter(item => !item.completed)
            .sort((a, b) =>
                a.deadline.localeCompare(b.deadline)
            );

        // Deadline từ hôm nay đến 7 ngày tiếp theo
        const upcoming = pending.filter(item =>
            item.deadline >= today &&
            item.deadline <= isoDate(maxDate)
        );

        // Hiển thị ngày hiện tại
        dateLabel.textContent =
            `Hôm nay, ${now.toLocaleDateString("vi-VN", {
                weekday: "long",
                day: "2-digit",
                month: "2-digit",
                year: "numeric"
            })}. Cùng xem lịch trình và công việc của bạn nhé.`;

        // Ba ô thống kê
        todayCount.textContent =
            String(todayEvents.length).padStart(2, "0");

        pendingCount.textContent =
            String(pending.length).padStart(2, "0");

        upcomingCount.textContent =
            String(upcoming.length).padStart(2, "0");

        // Ba danh sách
        renderSchedule(todayEvents);
        renderTasks(pending, today);
        renderDeadlines(upcoming, today);
    }

    // ==========================================
    // 13. ĐÁNH DẤU HOÀN THÀNH
    // NGAY TRÊN TRANG TỔNG QUAN
    // ==========================================

    taskList.addEventListener("change", function (event) {

        const checkbox = event.target.closest(
            'input[type="checkbox"][data-task-id]'
        );

        if (!checkbox) return;

        const { tasks } = readData();

        const target = tasks.find(
            item => item.id === checkbox.dataset.taskId
        );

        if (!target) {
            render();
            return;
        }

        const updated = tasks.map(item =>
            item.id === target.id
                ? {
                    ...item,
                    completed: true
                }
                : item
        );

        try {
            localStorage.setItem(
                TASKS_KEY,
                JSON.stringify(updated)
            );

            render();

        } catch (error) {
            checkbox.checked = false;

            console.error(
                "PlanMe: Không lưu được trạng thái công việc:",
                error
            );

            alert(
                "Không thể lưu thay đổi công việc. " +
                "Vui lòng thử lại."
            );
        }
    });

    // ==========================================
    // 14. CẬP NHẬT KHI DỮ LIỆU THAY ĐỔI
    // ==========================================

    // Khi dữ liệu thay đổi ở một tab khác
    window.addEventListener("storage", function (event) {

        if (
            event.key === EVENTS_KEY ||
            event.key === TASKS_KEY ||
            event.key === null
        ) {
            render();
        }
    });

    // Khi quay lại trang từ trình duyệt
    window.addEventListener("pageshow", render);

    // Khi quay lại tab Tổng quan
    window.addEventListener("focus", render);

    // ==========================================
    // 15. KHỞI TẠO
    // ==========================================

    render();

});
