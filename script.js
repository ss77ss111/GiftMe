// ======================================
// АНИМАЦИЯ ЛЕПЕСТКОВ РОЗ
// ======================================

const petalsContainer = document.getElementById("petals");

function createPetals() {
    const numberOfPetals = 28;

    for (let i = 0; i < numberOfPetals; i++) {
        const petal = document.createElement("span");

        petal.classList.add("petal");

        petal.style.left = Math.random() * 100 + "vw";
        petal.style.animationDuration = (9 + Math.random() * 13) + "s";
        petal.style.animationDelay = (-Math.random() * 20) + "s";

        const size = 9 + Math.random() * 13;

        petal.style.width = size + "px";
        petal.style.height = size * 1.5 + "px";
        petal.style.opacity = 0.35 + Math.random() * 0.5;

        petalsContainer.appendChild(petal);
    }
}

createPetals();


// ======================================
// ЭЛЕМЕНТЫ ЧАТА
// ======================================

const chatForm = document.getElementById("chatForm");
const userInput = document.getElementById("userInput");
const messages = document.getElementById("messages");
const chatWindow = document.getElementById("chatWindow");
const minimizeButton = document.getElementById("minimize");


// ======================================
// ПЯТЬ ВАРИАНТОВ ОТВЕТОВ ИИ
// ======================================

function getBotAnswer(question) {

    const text = question.toLowerCase();

    if (
        text.includes("девуш") ||
        text.includes("женщин") ||
        text.includes("подруг")
    ) {
        return "Для девушки можно рассмотреть несколько красивых вариантов: изящное украшение, стильный парфюм, сертификат на впечатления, набор косметики или персонализированный аксессуар. Главное — учитывать её интересы и предпочтения. ♡";
    }

    if (
        text.includes("парн") ||
        text.includes("мужчин") ||
        text.includes("мальчик") ||
        text.includes("мужу")
    ) {
        return "Для парня можно выбрать качественный аксессуар, стильный парфюм, интересный гаджет, билет на мероприятие или необычный набор для его увлечения. Хороший вариант — подарок, связанный с тем, что ему действительно нравится.";
    }

    if (
        text.includes("мам") ||
        text.includes("родител")
    ) {
        return "Для мамы подойдут изящное украшение, красивый букет, сертификат на отдых, уютный набор для дома или персональный подарок с памятными фотографиями. Особенно ценными могут стать вещи с личным смыслом. 🌹";
    }

    if (
        text.includes("бюджет") ||
        text.includes("руб") ||
        text.includes("денег") ||
        text.includes("стоим") ||
        text.includes("тысяч")
    ) {
        return "При выборе подарка важно учитывать бюджет. Можно найти интересные варианты в разных ценовых категориях: от небольших персональных аксессуаров до впечатлений, украшений и оригинальных подарочных наборов. Расскажи, на какую сумму ориентируешься.";
    }

    if (
        text.includes("необыч") ||
        text.includes("оригинал") ||
        text.includes("интересн") ||
        text.includes("креатив")
    ) {
        return "Если хочется чего-то необычного, попробуй рассмотреть персональную карту звёздного неба, индивидуальную иллюстрацию, коробку воспоминаний, мастер-класс или впечатление, которое останется в памяти надолго. ✨";
    }

    return "Я помогу подобрать интересный подарок! Расскажи немного подробнее: кому предназначен подарок, какой повод и какой бюджет ты рассматриваешь. Так я смогу предложить более подходящие идеи. ♡";
}


// ======================================
// ДОБАВЛЕНИЕ СООБЩЕНИЙ
// ======================================

function addMessage(text, type) {

    const message = document.createElement("div");

    message.classList.add("message");

    if (type === "user") {
        message.classList.add("user-message");
    } else {
        message.classList.add("bot-message");
    }

    const label = document.createElement("span");
    label.classList.add("message-time");

    label.textContent = type === "user"
        ? "YOU"
        : "GIFTME ASSISTANT";

    message.appendChild(label);

    const content = document.createElement("div");
    content.textContent = text;

    message.appendChild(content);

    messages.appendChild(message);

    messages.scrollTop = messages.scrollHeight;
}


// ======================================
// ОТПРАВКА СООБЩЕНИЯ
// ======================================

chatForm.addEventListener("submit", function(event) {

    event.preventDefault();

    const question = userInput.value.trim();

    if (!question) {
        return;
    }

    addMessage(question, "user");

    userInput.value = "";

    setTimeout(function() {

        const answer = getBotAnswer(question);

        addMessage(answer, "bot");

    }, 650);

});


// ======================================
// ГОТОВЫЕ ПОДСКАЗКИ
// ======================================

document.querySelectorAll(".suggestion").forEach(button => {

    button.addEventListener("click", function() {

        userInput.value = this.dataset.text;

        chatForm.requestSubmit();

    });

});


// ======================================
// СВОРАЧИВАНИЕ ОКОШКА
// ======================================

let chatMinimized = false;

minimizeButton.addEventListener("click", function() {

    chatMinimized = !chatMinimized;

    const chatContent = chatWindow.querySelector(".chat-content");

    if (chatMinimized) {

        chatContent.style.display = "none";
        chatWindow.style.minHeight = "auto";
        minimizeButton.textContent = "+";

    } else {

        chatContent.style.display = "block";
        chatWindow.style.minHeight = "475px";
        minimizeButton.textContent = "−";

    }

});