"use strict";

// ==========================================
// PLANME - MAIN.JS
// Lịch ngày / tuần / tháng
// Thêm / sửa / xóa sự kiện
// Chọn ngày trên lịch nhỏ
// Tìm kiếm sự kiện trên thanh công cụ
// Giờ 24h và lưu localStorage
// ==========================================

document.addEventListener("DOMContentLoaded", function () {
    if (!document.querySelector(".calendar-page")) return;

    const $ = id => document.getElementById(id);

    // ==========================================
    // 1. PHẦN TỬ HTML
    // ==========================================

    const previousButton = $("previous-week");
    const nextButton = $("next-week");
    const todayButton = $("today-button");
    const periodTitle = $("calendar-period");
    const calendarDisplay = $("calendar-display");
    const headingMonth = $("calendar-heading-month");

    const viewButtons = document.querySelectorAll(
        ".calendar-view-switch [data-view]"
    );

    const miniTitle = $("mini-calendar-title");
    const miniBody = $("mini-calendar-body");

    const openEventForm = $("open-event-form");
    const eventFormSection = $("event-form");
    const eventForm = $("add-event-form");

    const editingEventId = $("editing-event-id");
    const eventFormTitle = $("event-form-title");
    const eventFormMessage = $("event-form-message");

    const eventNameInput = $("event-name");
    const eventDateInput = $("event-date");
    const eventStartInput = $("event-start");
    const eventEndInput = $("event-end");
    const eventCategoryInput = $("event-category");
    const eventDescriptionInput = $("event-description");

    const saveEventButton = $("save-event-button");
    const cancelEditButton = $("cancel-edit-button");
    const deleteEventButton = $("delete-event-button");

    const startHourSelect = $("event-start-hour");
    const startMinuteSelect = $("event-start-minute");
    const endHourSelect = $("event-end-hour");
    const endMinuteSelect = $("event-end-minute");

    const searchForm = $("search-event-form");
    const searchInput = $("search-event");
    const searchSection = document.querySelector(
        ".calendar-search"
    );
    const calendarToolbar = document.querySelector(
        ".calendar-toolbar"
    );

    const required = [
        previousButton, nextButton, todayButton,
        periodTitle, calendarDisplay, miniTitle, miniBody,
        eventFormSection, eventForm,
        editingEventId, eventFormTitle, eventFormMessage,
        eventNameInput, eventDateInput,
        eventStartInput, eventEndInput,
        eventCategoryInput, eventDescriptionInput,
        saveEventButton, cancelEditButton, deleteEventButton,
        startHourSelect, startMinuteSelect,
        endHourSelect, endMinuteSelect
    ];

    if (required.some(element => !element)) {
        console.error(
            "PlanMe: Thiếu phần tử HTML cần thiết."
        );

        if (periodTitle) {
            periodTitle.textContent = "Lỗi tải lịch";
        }

        return;
    }

    // ==========================================
    // 2. DỮ LIỆU
    // ==========================================

    const STORAGE_KEY = "planme_events_v1";
    const HOUR_HEIGHT = 86;

    let currentDate = new Date();
    currentDate.setHours(12, 0, 0, 0);

    let currentView = "week";
    let highlightedEventId = null;

    const weekdayNames = [
        "CN", "T2", "T3", "T4", "T5", "T6", "T7"
    ];

    const sampleEvents = [
        {
            id: "sample-1",
            name: "Học trên lớp",
            date: "2026-10-12",
            start: "08:00",
            end: "09:00",
            category: "study",
            description: ""
        },
        {
            id: "sample-2",
            name: "Làm bài tập",
            date: "2026-10-13",
            start: "14:00",
            end: "15:00",
            category: "work",
            description: ""
        },
        {
            id: "sample-3",
            name: "Học lập trình Web",
            date: "2026-10-14",
            start: "08:00",
            end: "10:00",
            category: "study",
            description: ""
        },
        {
            id: "sample-4",
            name: "Họp nhóm đồ án",
            date: "2026-10-14",
            start: "14:00",
            end: "15:30",
            category: "work",
            description: ""
        },
        {
            id: "sample-5",
            name: "Ôn tiếng Nhật",
            date: "2026-10-14",
            start: "19:00",
            end: "20:00",
            category: "study",
            description: ""
        },
        {
            id: "sample-6",
            name: "Việc cá nhân",
            date: "2026-10-16",
            start: "09:00",
            end: "10:00",
            category: "personal",
            description: ""
        },
        {
            id: "sample-7",
            name: "Deadline báo cáo",
            date: "2026-10-16",
            start: "17:00",
            end: "18:00",
            category: "deadline",
            description: ""
        }
    ];

    function loadEvents() {
        try {
            const saved = localStorage.getItem(STORAGE_KEY);

            if (saved === null) {
                return sampleEvents.map(item => ({ ...item }));
            }

            const parsed = JSON.parse(saved);

            if (!Array.isArray(parsed)) {
                throw new Error("Dữ liệu không hợp lệ");
            }

            return parsed;
        } catch (error) {
            console.error("Lỗi đọc sự kiện:", error);
            return sampleEvents.map(item => ({ ...item }));
        }
    }

    let events = loadEvents();

    function saveEvents() {
        try {
            localStorage.setItem(
                STORAGE_KEY,
                JSON.stringify(events)
            );
            return true;
        } catch (error) {
            console.error("Lỗi lưu sự kiện:", error);
            return false;
        }
    }

    // ==========================================
    // 3. CÁC HÀM HỖ TRỢ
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

        return new Date(year, month - 1, day, 12);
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
            character => replacements[character]
        );
    }

    function normalizeText(value) {
        return String(value)
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .replace(/đ/g, "d")
            .replace(/Đ/g, "D")
            .toLowerCase()
            .trim();
    }

    function getMonday(date) {
        const monday = new Date(date);

        monday.setDate(
            monday.getDate() -
            ((monday.getDay() + 6) % 7)
        );

        return monday;
    }

    function getEventsByDate(date) {
        return events
            .filter(item => item.date === formatDate(date))
            .sort((a, b) => a.start.localeCompare(b.start));
    }

    function timeToMinutes(time) {
        const [hours, minutes] =
            time.split(":").map(Number);

        return hours * 60 + minutes;
    }

    function generateEventId() {
        if (
            typeof crypto !== "undefined" &&
            typeof crypto.randomUUID === "function"
        ) {
            return crypto.randomUUID();
        }

        return (
            "event-" + Date.now() + "-" +
            Math.random().toString(36).slice(2)
        );
    }

    function getCategory(category) {
        const allowed = [
            "study", "work", "personal", "deadline"
        ];

        return allowed.includes(category)
            ? category
            : "personal";
    }

    function showMessage(message) {
        eventFormMessage.textContent = message;
    }

    // ==========================================
    // 4. BỘ CHỌN GIỜ 24H
    // ==========================================

    function createTimeOptions(select, max, placeholder) {
        select.innerHTML = "";

        const firstOption = document.createElement("option");
        firstOption.value = "";
        firstOption.textContent = placeholder;

        select.appendChild(firstOption);

        for (let i = 0; i <= max; i++) {
            const value = String(i).padStart(2, "0");

            const option = document.createElement("option");
            option.value = value;
            option.textContent = value;

            select.appendChild(option);
        }
    }

    createTimeOptions(startHourSelect, 23, "Chọn giờ");
    createTimeOptions(startMinuteSelect, 59, "Chọn phút");
    createTimeOptions(endHourSelect, 23, "Chọn giờ");
    createTimeOptions(endMinuteSelect, 59, "Chọn phút");

    function syncTimeInput(type) {
        const hour = type === "start"
            ? startHourSelect
            : endHourSelect;

        const minute = type === "start"
            ? startMinuteSelect
            : endMinuteSelect;

        const hidden = type === "start"
            ? eventStartInput
            : eventEndInput;

        hidden.value = hour.value && minute.value
            ? `${hour.value}:${minute.value}`
            : "";
    }

    function setTimePicker(type, value) {
        const hour = type === "start"
            ? startHourSelect
            : endHourSelect;

        const minute = type === "start"
            ? startMinuteSelect
            : endMinuteSelect;

        if (!value) {
            hour.value = "";
            minute.value = "";
        } else {
            const parts = value.split(":");
            hour.value = parts[0];
            minute.value = parts[1];
        }

        syncTimeInput(type);
    }

    startHourSelect.addEventListener(
        "change", () => syncTimeInput("start")
    );

    startMinuteSelect.addEventListener(
        "change", () => syncTimeInput("start")
    );

    endHourSelect.addEventListener(
        "change", () => syncTimeInput("end")
    );

    endMinuteSelect.addEventListener(
        "change", () => syncTimeInput("end")
    );

    // ==========================================
    // 5. HIỂN THỊ SỰ KIỆN
    // ==========================================

    function renderEvent(event) {
        const id = escapeHTML(event.id);
        const name = escapeHTML(event.name);
        const start = escapeHTML(event.start);
        const end = escapeHTML(event.end);

        return `
            <button
                type="button"
                class="calendar-event event-${getCategory(event.category)}"
                data-event-id="${id}"
                title="Nhấn để chỉnh sửa sự kiện">

                ${name}

                <small>${start} - ${end}</small>
            </button>
        `;
    }

    function renderTimedEvent(event, layout) {
        const start = timeToMinutes(event.start);
        const end = timeToMinutes(event.end);

        const top = start / 60 * HOUR_HEIGHT;
        const height = (end - start) / 60 * HOUR_HEIGHT;

        const position = layout || {
            column: 0,
            total: 1
        };

        const width = 100 / position.total;
        const left = width * position.column;

        return `
            <button
                type="button"
                class="calendar-event calendar-event-timed
                       event-${getCategory(event.category)}"
                data-event-id="${escapeHTML(event.id)}"
                style="
                    top:${top}px;
                    height:${height}px;
                    left:calc(${left}% + 3px);
                    width:calc(${width}% - 6px);
                "
                title="${escapeHTML(event.name)}">

                <span class="calendar-event-name">
                    ${escapeHTML(event.name)}
                </span>

                <small>
                    ${escapeHTML(event.start)} -
                    ${escapeHTML(event.end)}
                </small>
            </button>
        `;
    }

    // ==========================================
    // 6. XỬ LÝ SỰ KIỆN TRÙNG GIỜ
    // ==========================================

    function getTimedLayouts(dayEvents) {
        const layouts = new Map();

        const sorted = [...dayEvents].sort(
            (a, b) =>
                timeToMinutes(a.start) -
                timeToMinutes(b.start)
        );

        let group = [];
        let groupEnd = -1;

        function finishGroup() {
            if (!group.length) return;

            const columns = [];

            for (const event of group) {
                const start = timeToMinutes(event.start);
                const end = timeToMinutes(event.end);

                let column = columns.findIndex(
                    lastEnd => lastEnd <= start
                );

                if (column === -1) {
                    column = columns.length;
                    columns.push(end);
                } else {
                    columns[column] = end;
                }

                layouts.set(String(event.id), {
                    column,
                    total: 1
                });
            }

            for (const event of group) {
                layouts.get(String(event.id)).total =
                    columns.length;
            }

            group = [];
            groupEnd = -1;
        }

        for (const event of sorted) {
            const start = timeToMinutes(event.start);
            const end = timeToMinutes(event.end);

            if (group.length && start >= groupEnd) {
                finishGroup();
            }

            group.push(event);
            groupEnd = Math.max(groupEnd, end);
        }

        finishGroup();
        return layouts;
    }

    // ==========================================
    // 7. LƯỚI GIỜ LỊCH NGÀY / TUẦN
    // ==========================================

    function renderTimeGrid(dates) {
        let header = "";
        let labels = "";
        let columns = "";

        for (const date of dates) {
            header += `
                <div class="planme-time-day-header">
                    ${weekdayNames[date.getDay()]}
                    ${date.getDate()}/${date.getMonth() + 1}
                </div>
            `;
        }

        for (let hour = 0; hour < 24; hour++) {
            labels += `
                <div class="planme-hour-label">
                    ${String(hour).padStart(2, "0")}:00
                </div>
            `;
        }

        for (const date of dates) {
            const dateString = formatDate(date);
            let slots = "";

            for (let hour = 0; hour < 24; hour++) {
                const time =
                    String(hour).padStart(2, "0") + ":00";

                slots += `
                    <button
                        type="button"
                        class="planme-hour-slot"
                        data-add-date="${dateString}"
                        data-add-time="${time}"
                        aria-label="Thêm sự kiện ${dateString} lúc ${time}">
                        <span>+</span>
                    </button>
                `;
            }

            const dayEvents = getEventsByDate(date);
            const layouts = getTimedLayouts(dayEvents);

            const eventHTML = dayEvents.map(item =>
                renderTimedEvent(
                    item,
                    layouts.get(String(item.id))
                )
            ).join("");

            columns += `
                <div class="planme-day-column">
                    ${slots}
                    ${eventHTML}
                </div>
            `;
        }

        return `
            <div class="calendar-grid-wrapper">
                <div
                    class="planme-time-grid"
                    style="--calendar-days:${dates.length}">

                    <div class="planme-time-header">
                        <div class="planme-time-corner">Giờ</div>
                        ${header}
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
    // 8. LỊCH NGÀY
    // ==========================================

    function renderDay() {
        const dateText =
            currentDate.toLocaleDateString("vi-VN");

        periodTitle.textContent = dateText;

        calendarDisplay.innerHTML = `
            <h2>Lịch ngày ${dateText}</h2>
            ${renderTimeGrid([new Date(currentDate)])}
        `;
    }

    // ==========================================
    // 9. LỊCH TUẦN
    // ==========================================

    function renderWeek() {
        const monday = getMonday(currentDate);
        const sunday = new Date(monday);

        sunday.setDate(monday.getDate() + 6);

        periodTitle.textContent =
            `${monday.toLocaleDateString("vi-VN")} – ` +
            `${sunday.toLocaleDateString("vi-VN")}`;

        const dates = [];

        for (let i = 0; i < 7; i++) {
            const date = new Date(monday);
            date.setDate(monday.getDate() + i);
            dates.push(date);
        }

        calendarDisplay.innerHTML = `
            <h2>Lịch tuần</h2>
            ${renderTimeGrid(dates)}
        `;
    }

    // ==========================================
    // 10. LỊCH THÁNG
    // ==========================================

    function renderMonth() {
        const year = currentDate.getFullYear();
        const month = currentDate.getMonth();

        periodTitle.textContent =
            `Tháng ${month + 1}/${year}`;

        const daysInMonth =
            new Date(year, month + 1, 0).getDate();

        const firstDay = new Date(year, month, 1);
        const offset = (firstDay.getDay() + 6) % 7;

        const totalCells = Math.ceil(
            (offset + daysInMonth) / 7
        ) * 7;

        let rows = "";

        for (let i = 0; i < totalCells; i++) {
            if (i % 7 === 0) rows += "<tr>";

            const dayNumber = i - offset + 1;

            if (
                dayNumber < 1 ||
                dayNumber > daysInMonth
            ) {
                rows += "<td></td>";
            } else {
                const date = new Date(
                    year, month, dayNumber
                );

                const dateString = formatDate(date);
                const dayEvents = getEventsByDate(date);

                const isToday =
                    dateString === formatDate(new Date());

                rows += `
                    <td class="${isToday ? "planme-today" : ""}">
                        <button
                            type="button"
                            class="calendar-day-button"
                            data-add-date="${dateString}">
                            ${dayNumber}
                            <span class="calendar-day-add">+</span>
                        </button>

                        ${dayEvents.map(renderEvent).join("")}
                    </td>
                `;
            }

            if (i % 7 === 6) rows += "</tr>";
        }

        calendarDisplay.innerHTML = `
            <h2>Lịch tháng ${month + 1}/${year}</h2>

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

                    <tbody>${rows}</tbody>
                </table>
            </div>
        `;
    }

    // ==========================================
    // 11. LỊCH THÁNG NHỎ
    // ==========================================

    function renderMiniCalendar() {
        if (!miniTitle || !miniBody) return;

        const year = currentDate.getFullYear();
        const month = currentDate.getMonth();

        miniTitle.textContent =
            `Tháng ${month + 1}/${year}`;

        const daysInMonth =
            new Date(year, month + 1, 0).getDate();

        const firstDay = new Date(year, month, 1);
        const offset = (firstDay.getDay() + 6) % 7;

        const totalCells = Math.ceil(
            (offset + daysInMonth) / 7
        ) * 7;

        let rows = "";

        for (let i = 0; i < totalCells; i++) {
            if (i % 7 === 0) rows += "<tr>";

            const dayNumber = i - offset + 1;

            if (
                dayNumber < 1 ||
                dayNumber > daysInMonth
            ) {
                rows += "<td></td>";
            } else {
                const date = new Date(
                    year, month, dayNumber
                );

                const dateString = formatDate(date);

                const selected =
                    dateString === formatDate(currentDate);

                rows += `
                    <td class="${selected ? "selected-date" : ""}">
                        <button
                            type="button"
                            class="mini-calendar-day
                                   ${selected ? "active" : ""}"
                            data-mini-date="${dateString}"
                            aria-label="Xem ngày ${dateString}">
                            ${dayNumber}
                        </button>
                    </td>
                `;
            }

            if (i % 7 === 6) rows += "</tr>";
        }

        miniBody.innerHTML = rows;
    }

    // ==========================================
    // 12. CẬP NHẬT LỊCH
    // ==========================================

    function renderCalendar() {
        viewButtons.forEach(button => {
            const active =
                button.dataset.view === currentView;

            button.classList.toggle("active", active);
            button.setAttribute(
                "aria-pressed",
                String(active)
            );
        });

        if (headingMonth) {
            headingMonth.textContent =
                `Tháng ${currentDate.getMonth() + 1} năm ` +
                currentDate.getFullYear();
        }

        if (currentView === "day") {
            renderDay();
        } else if (currentView === "week") {
            renderWeek();
        } else {
            renderMonth();
        }

        renderMiniCalendar();
    }

    // ==========================================
    // 13. ĐIỀU HƯỚNG LỊCH
    // ==========================================

    viewButtons.forEach(button => {
        button.addEventListener("click", function () {
            currentView = this.dataset.view;
            highlightedEventId = null;
            renderCalendar();
        });
    });

    previousButton.addEventListener("click", function () {
        highlightedEventId = null;

        if (currentView === "day") {
            currentDate.setDate(
                currentDate.getDate() - 1
            );
        } else if (currentView === "week") {
            currentDate.setDate(
                currentDate.getDate() - 7
            );
        } else {
            currentDate.setDate(1);
            currentDate.setMonth(
                currentDate.getMonth() - 1
            );
        }

        renderCalendar();
    });

    nextButton.addEventListener("click", function () {
        highlightedEventId = null;

        if (currentView === "day") {
            currentDate.setDate(
                currentDate.getDate() + 1
            );
        } else if (currentView === "week") {
            currentDate.setDate(
                currentDate.getDate() + 7
            );
        } else {
            currentDate.setDate(1);
            currentDate.setMonth(
                currentDate.getMonth() + 1
            );
        }

        renderCalendar();
    });

    todayButton.addEventListener("click", function () {
        currentDate = new Date();
        currentDate.setHours(12, 0, 0, 0);

        highlightedEventId = null;
        renderCalendar();
    });

    // ==========================================
    // 14. CHỌN NGÀY TRÊN LỊCH NHỎ
    // ==========================================

    miniBody.addEventListener("click", function (event) {
        const button = event.target.closest(
            "[data-mini-date]"
        );

        if (!button) return;

        currentDate = parseDate(
            button.dataset.miniDate
        );

        currentView = "day";
        highlightedEventId = null;

        renderCalendar();

        calendarDisplay.scrollIntoView({
            behavior: "smooth",
            block: "start"
        });
    });

    // ==========================================
    // 15. QUẢN LÝ FORM
    // ==========================================

    function resetEventForm() {
        eventForm.reset();

        editingEventId.value = "";
        saveEventButton.textContent = "Lưu sự kiện";

        cancelEditButton.hidden = true;
        deleteEventButton.hidden = true;

        eventFormTitle.textContent =
            "Thêm sự kiện mới";

        setTimePicker("start", "");
        setTimePicker("end", "");

        showMessage("");
    }

    function scrollToEventForm() {
        eventFormSection.scrollIntoView({
            behavior: "smooth",
            block: "start"
        });

        eventNameInput.focus({
            preventScroll: true
        });
    }

    function openAddEventForm(date, time = "") {
        resetEventForm();

        eventDateInput.value = date;

        if (time) {
            setTimePicker("start", time);

            const hour = Number(time.split(":")[0]);

            const endTime = hour < 23
                ? `${String(hour + 1).padStart(2, "0")}:00`
                : "23:59";

            setTimePicker("end", endTime);
        }

        scrollToEventForm();
    }

    if (openEventForm) {
        openEventForm.addEventListener("click", function () {
            openAddEventForm(
                formatDate(currentDate)
            );
        });
    }

    // ==========================================
    // 16. NHẤN VÀO LỊCH
    // ==========================================

    calendarDisplay.addEventListener("click", function (event) {
        const eventButton = event.target.closest(
            "[data-event-id]"
        );

        if (eventButton) {
            const selected = events.find(
                item =>
                    String(item.id) ===
                    eventButton.dataset.eventId
            );

            if (selected) {
                openEditEventForm(selected);
            }

            return;
        }

        const addButton = event.target.closest(
            "[data-add-date]"
        );

        if (addButton) {
            openAddEventForm(
                addButton.dataset.addDate,
                addButton.dataset.addTime || ""
            );
        }
    });

    // ==========================================
    // 17. SỬA SỰ KIỆN
    // ==========================================

    function openEditEventForm(selected) {
        resetEventForm();

        editingEventId.value = String(selected.id);
        eventNameInput.value = selected.name;
        eventDateInput.value = selected.date;

        setTimePicker("start", selected.start);
        setTimePicker("end", selected.end);

        eventDescriptionInput.value =
            selected.description || "";

        const categoryMap = {
            study: "hoc-tap",
            work: "cong-viec",
            personal: "ca-nhan",
            deadline: "deadline"
        };

        eventCategoryInput.value =
            categoryMap[selected.category] || "ca-nhan";

        saveEventButton.textContent =
            "Cập nhật sự kiện";

        cancelEditButton.hidden = false;
        deleteEventButton.hidden = false;

        eventFormTitle.textContent =
            "Chỉnh sửa sự kiện";

        showMessage(
            "Đang chỉnh sửa: " + selected.name
        );

        scrollToEventForm();
    }

    // ==========================================
    // 18. THÊM / CẬP NHẬT SỰ KIỆN
    // ==========================================

    eventForm.addEventListener("submit", function (event) {
        event.preventDefault();

        syncTimeInput("start");
        syncTimeInput("end");

        const name = eventNameInput.value.trim();
        const date = eventDateInput.value;
        const start = eventStartInput.value;
        const end = eventEndInput.value;

        const description =
            eventDescriptionInput.value.trim();

        if (name.length < 3) {
            showMessage(
                "Tên sự kiện phải có ít nhất 3 ký tự."
            );
            return;
        }

        if (!date || !start || !end) {
            showMessage(
                "Vui lòng nhập đầy đủ ngày và giờ."
            );
            return;
        }

        if (end <= start) {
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

        const eventData = {
            name,
            date,
            start,
            end,
            category:
                categoryMap[eventCategoryInput.value] ||
                "personal",
            description
        };

        const isEditing =
            editingEventId.value !== "";

        const previous = events.map(
            item => ({ ...item })
        );

        let savedId;

        if (isEditing) {
            const index = events.findIndex(
                item =>
                    String(item.id) === editingEventId.value
            );

            if (index === -1) {
                showMessage(
                    "Không tìm thấy sự kiện cần sửa."
                );
                return;
            }

            events[index] = {
                ...events[index],
                ...eventData
            };

            savedId = events[index].id;
        } else {
            savedId = generateEventId();

            events.push({
                id: savedId,
                ...eventData
            });
        }

        if (!saveEvents()) {
            events = previous;
            showMessage("Không thể lưu sự kiện.");
            return;
        }

        resetEventForm();

        currentDate = parseDate(date);
        currentView = "day";

        renderCalendar();
        highlightAndScroll(savedId);

        showMessage(
            isEditing
                ? "Đã cập nhật sự kiện thành công!"
                : "Đã thêm sự kiện thành công!"
        );

        refreshSearch();
    });

    // ==========================================
    // 19. XÓA SỰ KIỆN
    // ==========================================

    deleteEventButton.addEventListener("click", function () {
        const id = editingEventId.value;

        if (!id) return;

        const selected = events.find(
            item => String(item.id) === id
        );

        if (!selected) {
            showMessage(
                "Không tìm thấy sự kiện cần xóa."
            );
            return;
        }

        if (!window.confirm(
            `Bạn có chắc muốn xóa "${selected.name}" không?`
        )) {
            return;
        }

        const previous = events.slice();

        events = events.filter(
            item => String(item.id) !== id
        );

        if (!saveEvents()) {
            events = previous;
            showMessage("Không thể xóa sự kiện.");
            return;
        }

        resetEventForm();
        renderCalendar();
        refreshSearch();

        showMessage("Đã xóa sự kiện thành công!");
    });

    cancelEditButton.addEventListener(
        "click",
        resetEventForm
    );

    eventForm.addEventListener("reset", function () {
        editingEventId.value = "";
        saveEventButton.textContent = "Lưu sự kiện";
        cancelEditButton.hidden = true;
        deleteEventButton.hidden = true;

        eventFormTitle.textContent = "Thêm sự kiện mới";
        showMessage("");
    });

    // ==========================================
    // 20. CHUYỂN THANH TÌM KIẾM LÊN TRÊN
    // ==========================================

    if (calendarToolbar && searchSection && searchForm) {
        // Di chuyển khung tìm kiếm sẵn có vào
        // thanh công cụ, không tạo form thứ hai.
        calendarToolbar.appendChild(searchSection);

        searchSection.classList.add(
            "planme-compact-search"
        );

        const title = searchSection.querySelector("h2");

        if (title) title.hidden = true;

        const label = searchForm.querySelector("label");

        if (label) {
            label.classList.add("planme-visually-hidden");
        }

        if (searchInput) {
            searchInput.placeholder = "Tìm sự kiện...";
            searchInput.setAttribute(
                "aria-label",
                "Tìm kiếm sự kiện"
            );
        }

        const searchButton = searchForm.querySelector(
            'button[type="submit"]'
        );

        if (searchButton) {
            searchButton.textContent = "Tìm";
        }
    }

    // ==========================================
    // 21. KHUNG KẾT QUẢ TÌM KIẾM
    // ==========================================

    const searchResults = document.createElement("div");

    searchResults.id = "search-results";
    searchResults.className = "planme-search-results";
    searchResults.hidden = true;

    searchResults.setAttribute(
        "aria-live",
        "polite"
    );

    if (calendarToolbar) {
        calendarToolbar.insertAdjacentElement(
            "afterend",
            searchResults
        );
    }

    function findEvents(keyword) {
        const normalized = normalizeText(keyword);

        if (!normalized) return [];

        return events
            .filter(item =>
                normalizeText(item.name).includes(normalized)
            )
            .sort((a, b) =>
                a.date.localeCompare(b.date) ||
                a.start.localeCompare(b.start)
            );
    }

    function renderSearchResults(keyword) {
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

        let html = `
            <div class="planme-search-heading">
                <strong>Kết quả tìm kiếm</strong>
                <span>${found.length} sự kiện</span>
            </div>

            <div class="planme-search-list">
        `;

        for (const item of found) {
            const dateText = parseDate(
                item.date
            ).toLocaleDateString("vi-VN");

            const categoryText = {
                study: "Học tập",
                work: "Công việc",
                personal: "Cá nhân",
                deadline: "Deadline"
            }[item.category] || "Cá nhân";

            html += `
                <button
                    type="button"
                    class="planme-search-item"
                    data-search-event-id="${escapeHTML(item.id)}">

                    <span class="planme-search-dot
                                 event-${getCategory(item.category)}">
                    </span>

                    <span class="planme-search-item-info">
                        <strong>${escapeHTML(item.name)}</strong>
                        <small>
                            ${dateText} ·
                            ${escapeHTML(item.start)} -
                            ${escapeHTML(item.end)} ·
                            ${categoryText}
                        </small>
                    </span>

                    <span aria-hidden="true">›</span>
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
            renderSearchResults(searchInput.value);
        }
    }

    // ==========================================
    // 22. CHUYỂN ĐẾN ĐÚNG SỰ KIỆN
    // ==========================================

    function highlightAndScroll(id) {
        highlightedEventId = String(id);

        requestAnimationFrame(function () {
            const buttons = Array.from(
                calendarDisplay.querySelectorAll(
                    "[data-event-id]"
                )
            );

            const target = buttons.find(
                button =>
                    button.dataset.eventId ===
                    highlightedEventId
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

    function goToEvent(selected) {
        currentDate = parseDate(selected.date);
        currentView = "day";

        renderCalendar();
        highlightAndScroll(selected.id);
    }

    // ==========================================
    // 23. XỬ LÝ TÌM KIẾM
    // ==========================================

    if (searchForm && searchInput) {
        searchForm.addEventListener("submit", function (event) {
            event.preventDefault();

            const keyword = searchInput.value.trim();
            const found = renderSearchResults(keyword);

            // Chỉ có 1 kết quả: chuyển đến ngay.
            if (found.length === 1) {
                goToEvent(found[0]);
            }

            // Nhiều kết quả: hiển thị danh sách.
        });

        searchInput.addEventListener("input", function () {
            renderSearchResults(this.value);
        });

        searchResults.addEventListener("click", function (event) {
            const button = event.target.closest(
                "[data-search-event-id]"
            );

            if (!button) return;

            const selected = events.find(
                item =>
                    String(item.id) ===
                    button.dataset.searchEventId
            );

            if (selected) {
                goToEvent(selected);
            }
        });
    }

    // ==========================================
    // 24. GIAO DIỆN THANH TÌM KIẾM GỌN
    // ==========================================

    const customStyle = document.createElement("style");
    customStyle.id = "planme-search-style";

    customStyle.textContent = `
        /* Thanh công cụ */

        .calendar-page .calendar-toolbar {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        /* Khung tìm kiếm nhỏ */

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

        /* Danh sách kết quả */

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

        /* Làm nổi bật kết quả trên lịch */

        .calendar-page .calendar-event.planme-search-highlight {
            outline: 3px solid #358e7c !important;
            outline-offset: 2px;
            box-shadow: 0 0 0 5px rgba(101,185,168,.18);
            z-index: 10;
        }

        @media (max-width: 900px) {
            .calendar-page .planme-compact-search {
                flex: 1 1 100%;
            }
        }

        /* Nút ngày trên lịch nhỏ */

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
    `;

    document.head.appendChild(customStyle);

    // ==========================================
    // 25. HIỂN THỊ LỊCH LẦN ĐẦU
    // ==========================================

    renderCalendar();
});