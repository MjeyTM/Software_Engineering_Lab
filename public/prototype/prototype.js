"use strict";

const existingPatient = { name: "نیلوفر نمونه", id: "0000000101", record: "HIS-000001" };
const state = {
    stage: "reception",
    patient: null,
    admitted: false,
    discharged: false,
    bed: null,
    service: null,
    sample: null,
    result: null,
    priority: null,
    published: false,
    paid: 0,
};

const byId = (id) => document.getElementById(id);
const money = (amount) => amount.toLocaleString("fa-IR") + " ریال";
const price = () => state.service === "آزمایش خون (CBC)" ? 620000 : 420000;

function message(text) {
    const notice = byId("notice");
    notice.textContent = text;
    notice.hidden = !text;
}

function available(stage) {
    return {
        reception: true,
        doctor: state.admitted,
        lab: Boolean(state.service),
        reviewer: Boolean(state.result),
        billing: state.published,
    }[stage];
}

function navigate(stage) {
    if (!available(stage)) return;
    state.stage = stage;
    message("");
    render();
    document.querySelector("[data-stage=" + stage + "] h2").focus();
}

function render() {
    for (const section of document.querySelectorAll("[data-stage]")) {
        section.hidden = section.dataset.stage !== state.stage;
    }
    for (const button of document.querySelectorAll("[data-go]")) {
        button.disabled = !available(button.dataset.go);
        if (button.classList.contains("nav-link")) {
            if (button.dataset.go === state.stage) button.setAttribute("aria-current", "page");
            else button.removeAttribute("aria-current");
        } else {
            button.hidden = button.disabled;
        }
    }
    const labels = {
        patient: state.patient?.name,
        record: state.patient?.record,
        bed: state.discharged ? state.bed + " · آزاد" : state.bed,
        test: state.service,
    };
    for (const [attribute, label] of Object.entries(labels)) {
        for (const element of document.querySelectorAll("[data-" + attribute + "]")) {
            element.textContent = label || "—";
        }
    }
    byId("visit-status").textContent = state.discharged ? "ترخیص‌شده" : state.admitted ? "باز" : "در انتظار پذیرش";
    const orderLabel = state.published ? "منتشرشده" : state.result ? "پیش‌نویس" : state.service ? "در انتظار اقدام" : "ثبت نشده";
    byId("order-status").textContent = byId("doctor-status").textContent = orderLabel;
    byId("prototype-allergy").hidden = state.patient?.id !== existingPatient.id;
    byId("order").hidden = Boolean(state.service);
    byId("doctor-order").hidden = !state.service;
    byId("doctor-result").hidden = !state.published;
    byId("doctor-result").textContent = state.published ? state.result : "";
    byId("discharge").hidden = !state.published || state.discharged;
    byId("discharge-document").hidden = !state.discharged;
    byId("draft").hidden = state.published;
    byId("lab-completed").hidden = !state.published;
    byId("publish").hidden = state.published;
    byId("review-status").textContent = state.published ? "منتشرشده" : "پیش‌نویس";
    byId("sample-code").textContent = state.sample || "";
    byId("sample-priority").textContent = state.priority || "";
    byId("lab-result").textContent = state.result || "";
    if (state.published) {
        const balance = 250000 + price() - state.paid;
        byId("test-price").textContent = money(price());
        byId("paid").textContent = money(state.paid);
        byId("balance").textContent = money(balance);
        byId("pay").hidden = balance === 0;
        byId("pay").elements.amount.max = balance;
        byId("pay").elements.amount.value = balance;
    }
}

function foundPatient() {
    byId("search-response").textContent = state.patient.name + " · " + state.patient.record;
    byId("register").hidden = true;
    byId("admit").hidden = state.admitted;
    render();
}

byId("search").addEventListener("submit", (event) => {
    event.preventDefault();
    const value = event.currentTarget.elements.identifier.value.trim().toUpperCase();
    const patient = [existingPatient, state.patient].filter(Boolean).find((record) => record.id === value || record.record === value);
    if (patient && (!state.admitted || patient.id === state.patient.id)) {
        state.patient = patient;
        foundPatient();
    } else {
        byId("admit").hidden = true;
        byId("register").hidden = state.admitted;
        byId("register").elements.identity.value = /^[0-9]{10}$/.test(value) ? value : "";
        byId("search-response").textContent = state.admitted ? "این سناریو یک مراجعه فعال دارد." : "پرونده‌ای پیدا نشد. می‌توانید بیمار نمونه ثبت کنید.";
    }
});

byId("register").addEventListener("submit", (event) => {
    event.preventDefault();
    const fields = new FormData(event.currentTarget);
    if ([existingPatient.id, state.patient?.id].includes(fields.get("identity"))) {
        byId("search-response").textContent = "هشدار پرونده تکراری. این کد ملی قبلاً ثبت شده است.";
        return;
    }
    state.patient = { id: fields.get("identity"), name: fields.get("name").trim(), record: "HIS-000002" };
    foundPatient();
    message("پرونده نمونه ثبت شد.");
});

byId("admit").addEventListener("submit", (event) => {
    event.preventDefault();
    state.bed = event.currentTarget.elements.bed.value;
    state.admitted = true;
    byId("admit").hidden = true;
    byId("search").hidden = true;
    render();
    message("مراجعه ثبت شد و تخت تخصیص یافت.");
});

byId("order").addEventListener("submit", (event) => {
    event.preventDefault();
    state.service = event.currentTarget.elements.test.value;
    render();
    message("دستور ثبت شد و در صف آزمایشگاه قرار گرفت.");
});

byId("draft").addEventListener("submit", (event) => {
    event.preventDefault();
    const fields = new FormData(event.currentTarget);
    state.sample = fields.get("sample").toUpperCase();
    state.result = fields.get("result").trim();
    state.priority = fields.get("priority");
    render();
    message("پیش‌نویس ذخیره شد و برای تأیید در دسترس است.");
});

byId("publish").addEventListener("click", () => {
    state.published = true;
    render();
    message("نتیجه نهایی در پرونده بالینی منتشر شد.");
});

byId("pay").addEventListener("submit", (event) => {
    event.preventDefault();
    state.paid += Number(event.currentTarget.elements.amount.value);
    render();
    message("پرداخت ثبت شد.");
});

byId("discharge").addEventListener("submit", (event) => {
    event.preventDefault();
    byId("discharge-summary").textContent = event.currentTarget.elements.summary.value;
    state.discharged = true;
    render();
    message("مراجعه بسته شد و تخت دوباره قابل تخصیص است.");
});

for (const button of document.querySelectorAll("[data-go]")) {
    button.addEventListener("click", () => navigate(button.dataset.go));
}
byId("restart").addEventListener("click", () => window.location.reload());
byId("print-prototype").addEventListener("click", () => window.print());
render();
