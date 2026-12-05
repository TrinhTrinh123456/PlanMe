
"use strict";

// ==========================================
// PLANME - MAIN.JS
// Lịch ngày / tuần / tháng
// Quản lý sự kiện bằng PHP API + MySQL
// Mỗi tài khoản có dữ liệu riêng
// ==========================================

document.addEventListener("DOMContentLoaded", () => {
    if (!document.querySelector(".calendar-page")) return;

    const $ = id => document.getElementById(id);

    // ==========================================
    // 1. PHẦN TỬ HTML
    // ==========================================

    const prevBtn = $("previous-week");
    const nextBtn = $("next-week");
    const todayBtn = $("today-button");

    const period = $("calendar-period");
    const display = $("calendar-display");
    const headingMonth = $("calendar-heading-month");

    const miniTitle = $("mini-calendar-title");
    const miniBody = $("mini-calendar-body");

    const openBtn = $("open-event-form");
    const formSection = $("event-form");
    const form = $("add-event-form");

    const editingId = $("editing-event-id");
    const formTitle = $("event-form-title");
    const formMessage = $("event-form-message");

    const nameInput = $("event-name");
    const dateInput = $("event-date");
    const startInput = $("event-start");
    const endInput = $("event-end");

    const allDayInput = $("event-all-day");
    const colorInput = $("event-color");
    const colorPreview = $("event-color-preview");
    const categoryInput = $("event-category");
    const descInput = $("event-description");

    const saveBtn = $("save-event-button");
    const cancelBtn = $("cancel-edit-button");
    const deleteBtn = $("delete-event-button");

    const sh = $("event-start-hour");
    const sm = $("event-start-minute");
    const eh = $("event-end-hour");
    const em = $("event-end-minute");

    const searchForm = $("search-event-form");
    const searchInput = $("search-event");

    const searchSection = document.querySelector(
        ".calendar-search"
    );

    const toolbar = document.querySelector(
        ".calendar-toolbar"
    );

    const viewButtons = document.querySelectorAll(
        ".calendar-view-switch [data-view]"
    );

    const essentials = [
        prevBtn, nextBtn, todayBtn,
        period, display, miniTitle, miniBody,
        formSection, form, editingId,
        formTitle, formMessage,
        nameInput, dateInput,
        startInput, endInput,
        allDayInput, colorInput, colorPreview, categoryInput, descInput,
        saveBtn, cancelBtn, deleteBtn,
        sh, sm, eh, em
    ];

    if (essentials.some(node => !node)) {
        console.error(
            "PlanMe: Thiếu phần tử HTML cho trang lịch."
        );

        if (period) {
            period.textContent = "Lỗi tải lịch";
        }

        return;
    }

    // ==========================================
    // 2. CẤU HÌNH VÀ DỮ LIỆU
    // ==========================================

    const API_URL = "api/su-kien.php";
    const HOUR_HEIGHT = 86;

    const weekdays = [
        "CN", "T2", "T3", "T4", "T5", "T6", "T7"
    ];

    let currentDate = new Date();

    currentDate.setHours(12, 0, 0, 0);

    let view = "week";
    let events = [];

    let csrf = "";
    let ready = false;
    let busy = false;

    let selectedHighlightId = "";

    // ==========================================
    // 3. HÀM HỖ TRỢ
    // ==========================================

    function formatDate(date) {
        const year = date.getFullYear();

        const month = String(
            date.getMonth() + 1
        ).padStart(2, "0");

        const day = String(
            date.getDate()
        ).padStart(2, "0");

        return `${year}-${month}-${day}`;
    }

    function parseDate(value) {
        const [year, month, day] =
            value.split("-").map(Number);

        return new Date(
            year,
            month - 1,
            day,
            12
        );
    }

    function escapeHTML(value) {
        const replacements = {
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#39;"
        };

        return String(value).replace(
            /[&<>"']/g,
            char => replacements[char]
        );
    }

    function normalizeText(text) {
        return String(text)
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .replace(/đ/g, "d")
            .replace(/Đ/g, "D")
            .toLowerCase()
            .trim();
    }

    function getMonday(day) {
        const monday = new Date(day);

        monday.setDate(
            monday.getDate() -
            ((monday.getDay() + 6) % 7)
        );

        return monday;
    }

    function getEventsByDate(date) {
        return events
            .filter(
                item => item.date === formatDate(date)
            )
            .sort(
                (a, b) => Number(b.allDay) - Number(a.allDay) || a.start.localeCompare(b.start)
            );
    }

    function getCategory(value) {
        const allowed = [
            "study",
            "work",
            "personal",
            "deadline"
        ];

        return allowed.includes(value)
            ? value
            : "personal";
    }

    function validColor(value) {
        return typeof value === "string" && /^#[0-9a-f]{6}$/i.test(value) ? value.toUpperCase() : "";
    }

    function normalizeEvent(item) {
        const allDay = item.allDay === true || item.allDay === 1 || item.allDay === "1";
        return {
            id: String(item.id), name: String(item.name || ""),
            date: String(item.date || ""), allDay,
            start: allDay ? "" : String(item.start || "").slice(0, 5),
            end: allDay ? "" : String(item.end || "").slice(0, 5),
            category: getCategory(item.category), color: validColor(item.color),
            description: String(item.description || "")
        };
    }

    function eventTimeLabel(item) {
        return item.allDay ? "Cả ngày" : `${item.start} – ${item.end}`;
    }

    function eventColorStyle(item) {
        const color = validColor(item.color);
        return color ? `background-color:${color}33;color:#243D39;border-left-color:${color};` : "";
    }

    function minutes(time) {
        const [hour, minute] =
            time.split(":").map(Number);

        return hour * 60 + minute;
    }

    function showMessage(text) {
        formMessage.textContent = text;
    }

    // ==========================================
    // 4. THÔNG BÁO TRẠNG THÁI MYSQL
    // ==========================================

    const statusBox = document.createElement("div");

    statusBox.setAttribute("role", "status");
    statusBox.className = "planme-api-status";

    display.insertAdjacentElement(
        "beforebegin",
        statusBox
    );

    function setStatus(text, error = false) {
        statusBox.textContent = text;
        statusBox.hidden = !text;

        statusBox.classList.toggle(
            "is-error",
            error
        );
    }

    function setBusy(value) {
        busy = value;

        saveBtn.disabled = value || !ready;
        deleteBtn.disabled = value || !ready;
    }

    // ==========================================
    // 5. GỌI PHP API
    // ==========================================

    async function api(method, payload) {
        const options = {
            method: method,
            credentials: "same-origin",
            cache: "no-store",
            headers: {
                "Accept": "application/json"
            }
        };

        if (payload) {
            options.headers["Content-Type"] =
                "application/json";

            options.body = JSON.stringify({
                ...payload,
                csrf_token: csrf
            });
        }

        const response = await fetch(
            API_URL,
            options
        );

        let result;

        try {
            result = await response.json();
        } catch {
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
    // 6. TẢI SỰ KIỆN TỪ MYSQL
    // ==========================================

    async function loadEvents() {
        ready = false;
        setBusy(false);

        setStatus(
            "Đang tải lịch..."
        );

        try {
            const result = await api("GET");

            if (
                !Array.isArray(result.events) ||
                typeof result.csrf_token !== "string"
            ) {
                throw new Error(
                    "Không thể tải lịch. Vui lòng thử lại."
                );
            }

            csrf = result.csrf_token;

            events = result.events.map(normalizeEvent);

            ready = true;
            setBusy(false);
            setStatus("");

            renderCalendar();
            refreshSearch();

        } catch (error) {
            console.error(
                "PlanMe API:",
                error
            );

            events = [];

            setStatus(
                error.message +
                " Chức năng lưu bị khóa để tránh mất dữ liệu.",
                true
            );

            renderCalendar();
        }
    }

    // ==========================================
    // 7. BỘ CHỌN GIỜ 24H
    // ==========================================

    function options(select, max, placeholder) {
        select.innerHTML = `
            <option value="">
                ${placeholder}
            </option>
        `;

        for (let i = 0; i <= max; i++) {
            const value = String(i).padStart(
                2,
                "0"
            );

            select.add(
                new Option(value, value)
            );
        }
    }

    options(sh, 23, "Chọn giờ");
    options(sm, 59, "Chọn phút");
    options(eh, 23, "Chọn giờ");
    options(em, 59, "Chọn phút");

    function syncTime(type) {
        const hour = type === "start"
            ? sh
            : eh;

        const minute = type === "start"
            ? sm
            : em;

        const hidden = type === "start"
            ? startInput
            : endInput;

        hidden.value = hour.value && minute.value
            ? `${hour.value}:${minute.value}`
            : "";
    }

    function setTime(type, value) {
        const hour = type === "start"
            ? sh
            : eh;

        const minute = type === "start"
            ? sm
            : em;

        const parts = value
            ? value.split(":")
            : ["", ""];

        hour.value = parts[0];
        minute.value = parts[1];

        syncTime(type);
    }

    sh.addEventListener(
        "change",
        () => syncTime("start")
    );

    sm.addEventListener(
        "change",
        () => syncTime("start")
    );

    eh.addEventListener(
        "change",
        () => syncTime("end")
    );

    em.addEventListener(
        "change",
        () => syncTime("end")
    );

    // ==========================================
    // 8. SỰ KIỆN TRÙNG GIỜ
    // ==========================================

    function syncAllDay() {
        const allDay = allDayInput.checked;
        for (const input of [sh, sm, eh, em]) {
            input.required = !allDay;
            input.disabled = allDay;
        }
        form.querySelectorAll(".planme-time-field").forEach(field => {
            field.hidden = allDay;
        });
    }

    function syncColorPreview() {
        const defaults = {"hoc-tap":"#65B9A8", "cong-viec":"#78A8D8", "ca-nhan":"#B49AD6", deadline:"#D96C72"};
        colorPreview.style.backgroundColor = validColor(colorInput.value) || defaults[categoryInput.value] || "#65B9A8";
    }

    allDayInput.addEventListener("change", syncAllDay);
    colorInput.addEventListener("change", syncColorPreview);
    categoryInput.addEventListener("change", syncColorPreview);
    syncAllDay();
    syncColorPreview();

    function getTimedLayouts(dayEvents) {
        const layouts = new Map();

        const sorted = [...dayEvents].sort(
            (a, b) =>
                minutes(a.start) -
                minutes(b.start)
        );

        let group = [];
        let groupEnd = -1;

        function finish() {
            if (!group.length) return;

            const columns = [];

            for (const item of group) {
                const start = minutes(item.start);
                const end = minutes(item.end);

                let col = columns.findIndex(
                    last => last <= start
                );

                if (col === -1) {
                    col = columns.length;
                    columns.push(end);
                } else {
                    columns[col] = end;
                }

                layouts.set(
                    String(item.id),
                    {
                        column: col,
                        total: 1
                    }
                );
            }

            for (const item of group) {
                layouts.get(
                    String(item.id)
                ).total = columns.length;
            }

            group = [];
            groupEnd = -1;
        }

        for (const item of sorted) {
            const start = minutes(item.start);
            const end = minutes(item.end);

            if (
                group.length &&
                start >= groupEnd
            ) {
                finish();
            }

            group.push(item);
            groupEnd = Math.max(groupEnd, end);
        }

        finish();

        return layouts;
    }

    // ==========================================
    // 9. HIỂN THỊ SỰ KIỆN
    // ==========================================

    function renderTimed(
        item,
        layout = {
            column: 0,
            total: 1
        }
    ) {
        const top =
            minutes(item.start) / 60 * HOUR_HEIGHT;

        const height =
            (
                minutes(item.end) -
                minutes(item.start)
            ) / 60 * HOUR_HEIGHT;

        const width = 100 / layout.total;
        const left = width * layout.column;

        return `
            <button
                type="button"
                class="calendar-event calendar-event-timed
                       event-${getCategory(item.category)}"
                data-event-id="${escapeHTML(item.id)}"
                style="
                    top:${top}px;
                    height:${height}px;
                    left:calc(${left}% + 3px);
                    width:calc(${width}% - 6px);
                    ${eventColorStyle(item)}
                "
                title="${escapeHTML(item.name)}">

                <span class="calendar-event-name">
                    ${escapeHTML(item.name)}
                </span>

                <small>
                    ${escapeHTML(item.start)} -
                    ${escapeHTML(item.end)}
                </small>

            </button>
        `;
    }

    function renderShort(item) {
        return `
            <button
                type="button"
                class="calendar-event
                       event-${getCategory(item.category)}"
                data-event-id="${escapeHTML(item.id)}"
                style="${eventColorStyle(item)}"
                title="Nhấn để chỉnh sửa sự kiện">

                ${escapeHTML(item.name)}

                <small>${escapeHTML(eventTimeLabel(item))}</small>

            </button>
        `;
    }

    // ==========================================
    // 10. LƯỚI GIỜ NGÀY / TUẦN
    // ==========================================

    function renderTimeGrid(dates) {
        const headers = dates.map(day => `
            <div class="planme-time-day-header">
                ${weekdays[day.getDay()]}
                ${day.getDate()}/${day.getMonth() + 1}
            </div>
        `).join("");

        const allDayCells = dates.map(day => `
            <div class="planme-all-day-cell">
                ${getEventsByDate(day).filter(item => item.allDay).map(renderShort).join("")}
            </div>
        `).join("");

        const labels = Array.from(
            { length: 24 },
            (_, hour) => `
                <div class="planme-hour-label">
                    ${String(hour).padStart(2, "0")}:00
                </div>
            `
        ).join("");

        const columns = dates.map(day => {
            const date = formatDate(day);

            const slots = Array.from(
                { length: 24 },
                (_, hour) => {
                    const time =
                        `${String(hour).padStart(2, "0")}:00`;

                    return `
                        <button
                            type="button"
                            class="planme-hour-slot"
                            data-add-date="${date}"
                            data-add-time="${time}"
                            aria-label="Thêm sự kiện ${date} lúc ${time}">

                            <span>+</span>
                        </button>
                    `;
                }
            ).join("");

            const dayEvents = getEventsByDate(day).filter(item => !item.allDay);

            const layouts = getTimedLayouts(
                dayEvents
            );

            const eventHTML = dayEvents.map(
                item => renderTimed(
                    item,
                    layouts.get(String(item.id))
                )
            ).join("");

            return `
                <div class="planme-day-column">
                    ${slots}
                    ${eventHTML}
                </div>
            `;
        }).join("");

        return `
            <div class="calendar-grid-wrapper">

                <div
                    class="planme-time-grid"
                    style="--calendar-days:${dates.length}">

                    <div class="planme-time-header">
                        <div class="planme-time-corner">
                            Giờ
                        </div>

                        ${headers}
                    </div>

                    <div class="planme-all-day-row">
                        <div class="planme-all-day-label">Cả ngày</div>
                        ${allDayCells}
                    </div>

                    <div class="planme-time-body">
                        <div class="planme-hour-labels">
                            ${labels}
                        </div>

                        ${columns}
                    </div>

                </div>
            </div>
        `;
    }

    // ==========================================
    // 11. LỊCH NGÀY
    // ==========================================

    function renderDay() {
        const label =
            currentDate.toLocaleDateString("vi-VN");

        period.textContent = label;

        display.innerHTML = `
            <h2>Lịch ngày ${label}</h2>
            ${renderTimeGrid([new Date(currentDate)])}
        `;
    }

    // ==========================================
    // 12. LỊCH TUẦN
    // ==========================================

    function renderWeek() {
        const monday = getMonday(currentDate);
        const sunday = new Date(monday);

        sunday.setDate(
            monday.getDate() + 6
        );

        period.textContent =
            `${monday.toLocaleDateString("vi-VN")} – ` +
            `${sunday.toLocaleDateString("vi-VN")}`;

        const dates = Array.from(
            { length: 7 },
            (_, i) => {
                const date = new Date(monday);

                date.setDate(
                    monday.getDate() + i
                );

                return date;
            }
        );

        display.innerHTML = `
            <h2>Lịch tuần</h2>
            ${renderTimeGrid(dates)}
        `;
    }

    // ==========================================
    // 13. LỊCH THÁNG
    // ==========================================

    function renderMonth() {
        const year = currentDate.getFullYear();
        const month = currentDate.getMonth();

        period.textContent =
            `Tháng ${month + 1}/${year}`;

        const days = new Date(
            year,
            month + 1,
            0
        ).getDate();

        const offset = (
            new Date(
                year,
                month,
                1
            ).getDay() + 6
        ) % 7;

        const cells = Math.ceil(
            (offset + days) / 7
        ) * 7;

        let html = "";

        for (let i = 0; i < cells; i++) {
            if (i % 7 === 0) {
                html += "<tr>";
            }

            const day = i - offset + 1;

            if (day < 1 || day > days) {
                html += "<td></td>";
            } else {
                const dateObj = new Date(
                    year,
                    month,
                    day
                );

                const date = formatDate(dateObj);

                const isToday =
                    date === formatDate(new Date());

                html += `
                    <td class="${isToday ? "planme-today" : ""}">

                        <button
                            type="button"
                            class="calendar-day-button"
                            data-add-date="${date}">

                            ${day}

                            <span class="calendar-day-add">
                                +
                            </span>
                        </button>

                        ${getEventsByDate(dateObj)
                            .map(renderShort)
                            .join("")}

                    </td>
                `;
            }

            if (i % 7 === 6) {
                html += "</tr>";
            }
        }

        display.innerHTML = `
            <h2>
                Lịch tháng ${month + 1}/${year}
            </h2>

            <div class="calendar-grid-wrapper">

                <table class="weekly-calendar-table planme-month-table">

                    <thead>
                        <tr>
                            <th>T2</th>
                            <th>T3</th>
                            <th>T4</th>
                            <th>T5</th>
                            <th>T6</th>
                            <th>T7</th>
                            <th>CN</th>
                        </tr>
                    </thead>

                    <tbody>
                        ${html}
                    </tbody>

                </table>
            </div>
        `;
    }

    // ==========================================
    // 14. LỊCH THÁNG NHỎ
    // ==========================================

    function renderMini() {
        const year = currentDate.getFullYear();
        const month = currentDate.getMonth();

        miniTitle.textContent =
            `Tháng ${month + 1}/${year}`;

        const days = new Date(
            year,
            month + 1,
            0
        ).getDate();

        const offset = (
            new Date(
                year,
                month,
                1
            ).getDay() + 6
        ) % 7;

        const cells = Math.ceil(
            (offset + days) / 7
        ) * 7;

        let rows = "";

        for (let i = 0; i < cells; i++) {
            if (i % 7 === 0) {
                rows += "<tr>";
            }

            const day = i - offset + 1;

            if (day < 1 || day > days) {
                rows += "<td></td>";
            } else {
                const date = formatDate(
                    new Date(year, month, day)
                );

                const active =
                    date === formatDate(currentDate);

                rows += `
                    <td class="${active ? "selected-date" : ""}">

                        <button
                            type="button"
                            class="mini-calendar-day
                                   ${active ? "active" : ""}"
                            data-mini-date="${date}"
                            aria-label="Xem ngày ${date}">

                            ${day}
                        </button>
                    </td>
                `;
            }

            if (i % 7 === 6) {
                rows += "</tr>";
            }
        }

        miniBody.innerHTML = rows;
    }

    // ==========================================
    // 15. HIỂN THỊ LỊCH
    // ==========================================

    function renderCalendar() {
        viewButtons.forEach(button => {
            const active =
                button.dataset.view === view;

            button.classList.toggle(
                "active",
                active
            );

            button.setAttribute(
                "aria-pressed",
                String(active)
            );
        });

        if (headingMonth) {
            headingMonth.textContent =
                `Tháng ${currentDate.getMonth() + 1} ` +
                `năm ${currentDate.getFullYear()}`;
        }

        if (view === "day") {
            renderDay();
        } else if (view === "week") {
            renderWeek();
        } else {
            renderMonth();
        }

        renderMini();
    }

    // ==========================================
    // 16. ĐIỀU HƯỚNG
    // ==========================================

    viewButtons.forEach(button => {
        button.addEventListener("click", () => {
            view = button.dataset.view;
            selectedHighlightId = "";
            renderCalendar();
        });
    });

    function navigate(direction) {
        selectedHighlightId = "";

        if (view === "day") {
            currentDate.setDate(
                currentDate.getDate() + direction
            );
        } else if (view === "week") {
            currentDate.setDate(
                currentDate.getDate() +
                7 * direction
            );
        } else {
            currentDate.setDate(1);

            currentDate.setMonth(
                currentDate.getMonth() + direction
            );
        }

        renderCalendar();
    }

    prevBtn.addEventListener(
        "click",
        () => navigate(-1)
    );

    nextBtn.addEventListener(
        "click",
        () => navigate(1)
    );

    todayBtn.addEventListener("click", () => {
        currentDate = new Date();
        currentDate.setHours(12, 0, 0, 0);

        selectedHighlightId = "";
        renderCalendar();
    });

    miniBody.addEventListener("click", event => {
        const button = event.target.closest(
            "[data-mini-date]"
        );

        if (!button) return;

        currentDate = parseDate(
            button.dataset.miniDate
        );

        view = "day";
        selectedHighlightId = "";

        renderCalendar();

        display.scrollIntoView({
            behavior: "smooth",
            block: "start"
        });
    });

    // ==========================================
    // 17. QUẢN LÝ FORM SỰ KIỆN
    // ==========================================

    function resetForm() {
        form.reset();

        editingId.value = "";

        saveBtn.textContent = "Lưu sự kiện";

        cancelBtn.hidden = true;
        deleteBtn.hidden = true;

        formTitle.textContent =
            "Thêm sự kiện mới";

        setTime("start", "");
        setTime("end", "");
        syncAllDay();
        syncColorPreview();

        showMessage("");
    }

    function scrollToForm() {
        formSection.scrollIntoView({
            behavior: "smooth",
            block: "start"
        });

        nameInput.focus({
            preventScroll: true
        });
    }

    function openAdd(date, time = "") {
        resetForm();

        dateInput.value = date;

        if (time) {
            setTime("start", time);

            const hour = Number(
                time.split(":")[0]
            );

            const endTime = hour < 23
                ? `${String(hour + 1).padStart(2, "0")}:00`
                : "23:59";

            setTime("end", endTime);
        }

        scrollToForm();
    }

    function openEdit(item) {
        resetForm();

        editingId.value = String(item.id);
        nameInput.value = item.name;
        dateInput.value = item.date;

        setTime("start", item.start);
        setTime("end", item.end);

        descInput.value = item.description || "";

        const categoryMap = {
            study: "hoc-tap",
            work: "cong-viec",
            personal: "ca-nhan",
            deadline: "deadline"
        };

        categoryInput.value =
            categoryMap[item.category] ||
            "ca-nhan";

        allDayInput.checked = item.allDay;
        const color = validColor(item.color);
        // Giữ được màu hợp lệ đã lưu, kể cả ngoài bảng màu mặc định.
        if (color && !Array.from(colorInput.options).some(option => option.value === color)) {
            colorInput.add(new Option("Màu đã lưu (" + color + ")", color));
        }
        colorInput.value = color;
        syncAllDay();
        syncColorPreview();

        saveBtn.textContent =
            "Cập nhật sự kiện";

        cancelBtn.hidden = false;
        deleteBtn.hidden = false;

        formTitle.textContent =
            "Chỉnh sửa sự kiện";

        showMessage(
            "Đang chỉnh sửa: " + item.name
        );

        scrollToForm();
    }

    if (openBtn) {
        openBtn.addEventListener("click", () => {
            openAdd(formatDate(currentDate));
        });
    }

    display.addEventListener("click", event => {
        const itemBtn = event.target.closest(
            "[data-event-id]"
        );

        if (itemBtn) {
            const selected = events.find(
                item =>
                    String(item.id) ===
                    itemBtn.dataset.eventId
            );

            if (selected) {
                openEdit(selected);
            }

            return;
        }

        const add = event.target.closest(
            "[data-add-date]"
        );

        if (add) {
            openAdd(
                add.dataset.addDate,
                add.dataset.addTime || ""
            );
        }
    });

    // ==========================================
    // 18. THÊM / SỬA SỰ KIỆN VÀO MYSQL
    // ==========================================

    form.addEventListener("submit", async event => {
        event.preventDefault();

        if (!ready || busy) {
            showMessage(
                "Chưa tải được lịch. Vui lòng thử lại."
            );

            return;
        }

        syncTime("start");
        syncTime("end");

        const name = nameInput.value.trim();
        const date = dateInput.value;
        const allDay = allDayInput.checked;
        const start = allDay ? null : startInput.value;
        const end = allDay ? null : endInput.value;
        const color = validColor(colorInput.value) || null;

        if (name.length < 3) {
            showMessage(
                "Tên sự kiện phải có ít nhất 3 ký tự."
            );

            return;
        }

        if (!date || (!allDay && (!start || !end))) {
            showMessage(
                "Vui lòng nhập đầy đủ ngày và giờ."
            );

            return;
        }

        if (!allDay && end <= start) {
            showMessage(
                "Giờ kết thúc phải sau giờ bắt đầu."
            );

            return;
        }

        const categoryMap = {
            "hoc-tap": "study",
            "cong-viec": "work",
            "ca-nhan": "personal",
            deadline: "deadline"
        };

        const category =
            categoryMap[categoryInput.value] ||
            "personal";

        const data = {
            name,
            date,
            start,
            end,
            allDay,
            color,
            category,
            description: descInput.value.trim()
        };

        const id = editingId.value;
        const isEdit = id !== "";

        if (
            isEdit &&
            !events.some(
                item => String(item.id) === id
            )
        ) {
            showMessage(
                "Không tìm thấy sự kiện cần sửa."
            );

            return;
        }

        setBusy(true);

        showMessage(
            "Đang lưu sự kiện..."
        );

        try {
            const result = await api(
                "POST",
                {
                    action: isEdit
                        ? "update"
                        : "create",

                    ...(isEdit ? { id } : {}),

                    ...data
                }
            );

            if (
                !result.event ||
                !result.event.id
            ) {
                throw new Error(
                    "Không thể xác nhận sự kiện đã lưu. Vui lòng tải lại trang."
                );
            }

            const saved = normalizeEvent(result.event);

            if (isEdit) {
                events = events.map(
                    item =>
                        String(item.id) === id
                            ? saved
                            : item
                );
            } else {
                events.push(saved);
            }

            resetForm();

            currentDate = parseDate(date);
            view = "day";

            renderCalendar();
            highlightAndScroll(saved.id);
            refreshSearch();

            showMessage(
                isEdit
                    ? "Cập nhật sự kiện thành công!"
                    : "Thêm sự kiện thành công!"
            );

        } catch (error) {
            console.error(
                "Lỗi lưu sự kiện:",
                error
            );

            showMessage(
                "Không thể lưu: " + error.message
            );

        } finally {
            setBusy(false);
        }
    });

    // ==========================================
    // 19. XÓA SỰ KIỆN KHỎI MYSQL
    // ==========================================

    deleteBtn.addEventListener("click", async () => {
        if (!ready || busy) {
            showMessage(
                "Chưa tải được lịch. Vui lòng thử lại."
            );

            return;
        }

        const id = editingId.value;

        const item = events.find(
            event => String(event.id) === id
        );

        if (!id || !item) {
            showMessage(
                "Không tìm thấy sự kiện cần xóa."
            );

            return;
        }

        if (!confirm(
            `Bạn có chắc muốn xóa "${item.name}" không?`
        )) {
            return;
        }

        setBusy(true);

        showMessage(
            "Đang xóa sự kiện..."
        );

        try {
            await api(
                "POST",
                {
                    action: "delete",
                    id
                }
            );

            events = events.filter(
                event =>
                    String(event.id) !== id
            );

            resetForm();
            renderCalendar();
            refreshSearch();

            showMessage(
                "Xóa sự kiện thành công!"
            );

        } catch (error) {
            console.error(
                "Lỗi xóa sự kiện:",
                error
            );

            showMessage(
                "Không thể xóa: " + error.message
            );

        } finally {
            setBusy(false);
        }
    });

    cancelBtn.addEventListener(
        "click",
        resetForm
    );

    form.addEventListener("reset", () => {
        // Sự kiện reset chạy trước khi trình duyệt đặt lại giá trị form.
        queueMicrotask(() => { syncAllDay(); syncColorPreview(); });
        editingId.value = "";

        saveBtn.textContent =
            "Lưu sự kiện";

        cancelBtn.hidden = true;
        deleteBtn.hidden = true;

        formTitle.textContent =
            "Thêm sự kiện mới";

        showMessage("");
    });

    // ==========================================
    // 20. THANH TÌM KIẾM GỌN
    // ==========================================

    if (
        toolbar &&
        searchSection &&
        searchForm
    ) {
        toolbar.appendChild(searchSection);

        searchSection.classList.add(
            "planme-compact-search"
        );

        const title = searchSection.querySelector(
            "h2"
        );

        if (title) {
            title.hidden = true;
        }

        const label = searchForm.querySelector(
            "label"
        );

        if (label) {
            label.classList.add(
                "planme-visually-hidden"
            );
        }

        if (searchInput) {
            searchInput.placeholder =
                "Tìm sự kiện...";

            searchInput.setAttribute(
                "aria-label",
                "Tìm kiếm sự kiện"
            );
        }

        const button = searchForm.querySelector(
            'button[type="submit"]'
        );

        if (button) {
            button.textContent = "Tìm";
        }
    }

    // ==========================================
    // 21. KẾT QUẢ TÌM KIẾM
    // ==========================================

    const searchResults = document.createElement(
        "div"
    );

    searchResults.id = "search-results";

    searchResults.className =
        "planme-search-results";

    searchResults.hidden = true;

    searchResults.setAttribute(
        "aria-live",
        "polite"
    );

    if (toolbar) {
        toolbar.insertAdjacentElement(
            "afterend",
            searchResults
        );
    }

    function findEvents(keyword) {
        const query = normalizeText(keyword);

        if (!query) {
            return [];
        }

        return events
            .filter(item =>
                normalizeText(item.name)
                    .includes(query)
            )
            .sort(
                (a, b) =>
                    a.date.localeCompare(b.date) ||
                    a.start.localeCompare(b.start)
            );
    }

    function renderSearch(keyword) {
        const found = findEvents(keyword);

        if (!keyword.trim()) {
            searchResults.hidden = true;
            searchResults.innerHTML = "";

            return found;
        }

        searchResults.hidden = false;

        if (!found.length) {
            searchResults.innerHTML = `
                <p class="planme-search-empty">
                    Không tìm thấy sự kiện phù hợp.
                </p>
            `;

            return found;
        }

        const categoryNames = {
            study: "Học tập",
            work: "Công việc",
            personal: "Cá nhân",
            deadline: "Deadline"
        };

        let html = `
            <div class="planme-search-heading">

                <strong>
                    Kết quả tìm kiếm
                </strong>

                <span>
                    ${found.length} sự kiện
                </span>

            </div>

            <div class="planme-search-list">
        `;

        for (const item of found) {
            const dateText = parseDate(
                item.date
            ).toLocaleDateString("vi-VN");

            html += `
                <button
                    type="button"
                    class="planme-search-item"
                    data-search-event-id="${escapeHTML(item.id)}">

                    <span
                        class="planme-search-dot
                               event-${getCategory(item.category)}"
                        style="${validColor(item.color) ? `background-color:${validColor(item.color)};` : ""}">
                    </span>

                    <span class="planme-search-item-info">

                        <strong>
                            ${escapeHTML(item.name)}
                        </strong>

                        <small>
                            ${dateText} ·
                            ${escapeHTML(eventTimeLabel(item))} ·
                            ${categoryNames[item.category] || "Cá nhân"}
                        </small>

                    </span>

                    <span aria-hidden="true">
                        <svg class="pm-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
                    </span>

                </button>
            `;
        }

        html += "</div>";

        searchResults.innerHTML = html;

        return found;
    }

    function refreshSearch() {
        if (
            searchInput &&
            searchInput.value.trim() &&
            !searchResults.hidden
        ) {
            renderSearch(
                searchInput.value
            );
        }
    }

    // ==========================================
    // 22. ĐI ĐẾN SỰ KIỆN ĐƯỢC TÌM
    // ==========================================

    function highlightAndScroll(id) {
        selectedHighlightId = String(id);

        requestAnimationFrame(() => {
            const buttons = [
                ...display.querySelectorAll(
                    "[data-event-id]"
                )
            ];

            const target = buttons.find(
                button =>
                    button.dataset.eventId ===
                    selectedHighlightId
            );

            if (!target) return;

            buttons.forEach(button => {
                button.classList.remove(
                    "planme-search-highlight"
                );
            });

            target.classList.add(
                "planme-search-highlight"
            );

            target.scrollIntoView({
                behavior: "smooth",
                block: "center",
                inline: "nearest"
            });
        });
    }

    function goToEvent(item) {
        currentDate = parseDate(item.date);
        view = "day";

        renderCalendar();
        highlightAndScroll(item.id);
    }

    // ==========================================
    // 23. XỬ LÝ TÌM KIẾM
    // ==========================================

    if (searchForm && searchInput) {
        searchForm.addEventListener(
            "submit",
            event => {
                event.preventDefault();

                const found = renderSearch(
                    searchInput.value.trim()
                );

                if (found.length === 1) {
                    goToEvent(found[0]);
                }
            }
        );

        searchInput.addEventListener(
            "input",
            () => renderSearch(searchInput.value)
        );

        searchResults.addEventListener(
            "click",
            event => {
                const button = event.target.closest(
                    "[data-search-event-id]"
                );

                if (!button) return;

                const item = events.find(
                    event =>
                        String(event.id) ===
                        button.dataset.searchEventId
                );

                if (item) {
                    goToEvent(item);
                }
            }
        );
    }

    // ==========================================
    // 24. CSS BỔ SUNG CHO LỊCH
    // ==========================================

    const style = document.createElement("style");

    style.id = "planme-calendar-custom-style";

    style.textContent = `
        .calendar-page .calendar-toolbar {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .calendar-page .planme-compact-search {
            flex: 0 1 290px;
            min-width: 210px;
            margin: 0;
            padding: 0;
            border: none;
            background: transparent;
            box-shadow: none;
        }

        .calendar-page .planme-compact-search h2[hidden] {
            display: none !important;
        }

        .calendar-page .planme-visually-hidden {
            position: absolute !important;
            width: 1px !important;
            height: 1px !important;
            padding: 0 !important;
            margin: -1px !important;
            overflow: hidden !important;
            clip: rect(0, 0, 0, 0) !important;
            white-space: nowrap !important;
            border: 0 !important;
        }

        .calendar-page .planme-compact-search form {
            display: flex;
            align-items: center;
            flex-wrap: nowrap;
            gap: 8px;
            margin: 0;
            padding: 0;
        }

        .calendar-page .planme-compact-search input {
            flex: 1;
            min-width: 0;
            width: 100%;
            height: 40px;
            margin: 0;
            padding: 8px 12px;
            border: 1px solid #cfe5de;
            border-radius: 10px;
            background: white;
            color: #294d49;
            font-family: inherit;
            font-size: 13px;
        }

        .calendar-page .planme-compact-search input:focus {
            outline: none;
            border-color: #65b9a8;
            box-shadow: 0 0 0 3px rgba(101,185,168,.15);
        }

        .calendar-page .planme-compact-search button {
            flex: 0 0 auto;
            height: 40px;
            margin: 0;
            padding: 0 15px;
            border: none;
            border-radius: 10px;
            background: #65b9a8;
            color: white;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .calendar-page .planme-compact-search button:hover {
            background: #358e7c;
        }

        .calendar-page .planme-search-results {
            margin: 0 0 20px;
            padding: 16px;
            border: 1px solid #d4e9e3;
            border-radius: 14px;
            background: white;
        }

        .calendar-page .planme-search-results[hidden] {
            display: none !important;
        }

        .calendar-page .planme-search-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            gap: 10px;
            color: #294d49;
        }

        .calendar-page .planme-search-heading span {
            color: #64817b;
            font-size: 12px;
        }

        .calendar-page .planme-search-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .calendar-page .planme-search-item {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            padding: 12px;
            border: 1px solid #d4e9e3;
            border-radius: 10px;
            background: #f6fbf9;
            color: #294d49;
            font-family: inherit;
            text-align: left;
            cursor: pointer;
        }

        .calendar-page .planme-search-item:hover {
            background: #e7f6f1;
            border-color: #65b9a8;
        }

        .calendar-page .planme-search-item-info {
            display: flex;
            flex: 1;
            flex-direction: column;
            gap: 5px;
            min-width: 0;
        }

        .calendar-page .planme-search-item-info strong {
            font-size: 14px;
        }

        .calendar-page .planme-search-item-info small {
            color: #64817b;
            font-size: 12px;
        }

        .calendar-page .planme-search-dot {
            flex: 0 0 10px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #65b9a8;
        }

        .calendar-page .planme-search-dot.event-work {
            background: #78a8d8;
        }

        .calendar-page .planme-search-dot.event-personal {
            background: #b49ad6;
        }

        .calendar-page .planme-search-dot.event-deadline {
            background: #d96c72;
        }

        .calendar-page .planme-search-empty {
            margin: 0;
            color: #64817b;
            font-size: 14px;
        }

        .calendar-page .calendar-event.planme-search-highlight {
            outline: 3px solid #358e7c !important;
            outline-offset: 2px;
            box-shadow: 0 0 0 5px rgba(101,185,168,.18);
            z-index: 10;
        }

        .calendar-page .mini-calendar-day {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            margin: 0 auto;
            padding: 0;
            border: none;
            border-radius: 8px;
            background: transparent;
            color: #294d49;
            font-family: inherit;
            font-size: 13px;
            cursor: pointer;
        }

        .calendar-page .mini-calendar-day:hover {
            background: #d7f0ea;
        }

        .calendar-page .mini-calendar-day.active {
            background: #65b9a8;
            color: white;
            font-weight: 700;
        }

        .calendar-page #mini-calendar-body td.selected-date {
            background: transparent;
        }

        .calendar-page .planme-api-status {
            padding: 14px 16px;
            margin: 0 0 16px;
            border: 1px solid #cfe5de;
            border-radius: 12px;
            background: #e9f7f2;
            color: #276a54;
        }

        .calendar-page .planme-api-status.is-error {
            background: #fff0ef;
            color: #9b3535;
            border-color: #f0c8c4;
        }

        .calendar-page .planme-api-status[hidden] {
            display: none !important;
        }

        @media (max-width: 900px) {
            .calendar-page .planme-compact-search {
                flex: 1 1 100%;
            }
        }
    `;

    document.head.appendChild(style);

    // ==========================================
    // 25. KHỞI TẠO LỊCH
    // ==========================================

    renderCalendar();
    loadEvents();
});
