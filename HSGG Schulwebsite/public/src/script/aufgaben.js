document.addEventListener('DOMContentLoaded', () => {

    const checkboxes = document.querySelectorAll('.topic-checkbox');
    const topicCards = document.querySelectorAll('.topic-card');
    const progressPercent = document.getElementById('progress-percent');
    const progressSubtitle = document.getElementById('progress-subtitle');
    const hideLink = document.getElementById('hide-completed-link');

    const totalTopics = checkboxes.length;
    let topicsHidden = false;

    function updateProgress() {
        let checkedCount = 0;

        checkboxes.forEach(box => {
            if (box.checked) {
                checkedCount++;
            }
        });

        const percent = totalTopics > 0 ? Math.round((checkedCount / totalTopics) * 100) : 0;

        progressPercent.textContent = percent + '%';
        document.querySelector('.progress-fill').style.width = percent +'%';
        progressSubtitle.textContent = checkedCount + ' von ' + totalTopics + ' Themen abgeschlossen';
    }

    function toggleCompletedTopics() {
        topicsHidden = !topicsHidden;

        topicCards.forEach(card => {
            const checkbox = card.querySelector('.topic-checkbox');
            if (checkbox && checkbox.checked) {
                card.classList.toggle('hidden', topicsHidden);
            }
        });
        pdf-preview-container
        if (hideLink) {
            if (topicsHidden) {
                hideLink.textContent = 'Alle Themen anzeigen';
            } else {
                hideLink.textContent = 'Abgeschlossene Themen ausblenden';
            }
        }
    }

    checkboxes.forEach(box => {
        box.addEventListener('change', () => {
            const themaId = box.dataset.id;
            const status = box.checked ? 1 : 0;

            fetch('save_progress.php', {
                method: 'POST',
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: `themen_id=${themaId}&status=${status}`
            })
                .then(() => updateProgress());
        });
    });

    if (hideLink) {
        hideLink.addEventListener('click', toggleCompletedTopics);
    }

    updateProgress();
});

document.addEventListener('DOMContentLoaded', () => {
    // pdf vorschau
    const previewButtons = document.querySelectorAll('.preview-toggle-btn');

    previewButtons.forEach(button => {
        button.addEventListener('click', (e) => {
            e.preventDefault(); // Verhindert Standard-Button-Verhalten

            // Finde den Container im gleichen übergeordneten Element
            // Wir gehen hoch zum .topic-content und suchen darin den Container
            const cardContent = button.closest('.topic-content');
            const previewContainer = cardContent.querySelector('.pdf-preview-container');
            const iframe = previewContainer.querySelector('.pdf-iframe');
            const pdfUrl = button.dataset.pdfSrc;

            if (previewContainer.style.display === 'none') {
                // VORSCHAU ÖFFNEN
                if (!iframe.getAttribute('src')) {
                    iframe.setAttribute('src', pdfUrl + '#toolbar=0&navpanes=0&scrollbar=0');
                }

                // 2. Anzeigen
                previewContainer.style.display = 'block';

                // 3. Text ändern
                button.textContent = '🙈 Vorschau verbergen';

            } else {
                // VORSCHAU SCHLIEẞEN
                previewContainer.style.display = 'none';
                button.textContent = '👁️ Vorschau anzeigen';
            }
        });
    });
});

const pdfInput = document.getElementById('pdfInput');
const previewContainer = document.getElementById('pdfPreviewContainer');
const previewEmbed = document.getElementById('pdfPreview');
const toggleBtn = document.getElementById('togglePreviewBtn');

let previewVisible = false;
let uploadedPdfUrl = null;

// Button Klick (Vorschau anzeigen / verbergen)
toggleBtn.addEventListener('click', () => {
    previewVisible = !previewVisible;

    if (previewVisible) {
        previewContainer.style.display = 'block';
        toggleBtn.textContent = "Vorschau verbergen";

        // Wenn neue Datei existiert → neue anzeigen
        if (uploadedPdfUrl) {
            previewEmbed.src = uploadedPdfUrl;
        }
        // Sonst → alte PDF anzeigen
        else {
            const oldPdf = previewEmbed.dataset.oldPdf;
            if (oldPdf) {
                previewEmbed.src = oldPdf;
            }
        }
    } else {
        previewContainer.style.display = 'none';
        toggleBtn.textContent = "PDF-Vorschau anzeigen";
    }
});

// Wenn neue PDF ausgewählt wird
pdfInput.addEventListener('change', () => {
    const file = pdfInput.files[0];
    if (!file) return;

    if (file.type !== "application/pdf") {
        alert("Bitte nur PDF-Dateien auswählen.");
        return;
    }

    uploadedPdfUrl = URL.createObjectURL(file);

    // Wenn Vorschau bereits offen ist → sofort aktualisieren
    if (previewVisible) {
        previewEmbed.src = uploadedPdfUrl;
    }
});

/**
 * Toggelt den Status einer Aufgabe (nur wenn kein Quiz existiert)
 */
function toggleThemaStatus(checkbox, themaId) {
    // Checkbox vorübergehend deaktivieren, während wir laden
    checkbox.disabled = true;

    fetch('/toggle_status', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ thema_id: themaId })
    })
        .then(response => response.json())
        .then(data => {
            checkbox.disabled = false; // Wieder aktivieren

            if (data.success) {
                console.log('Status aktualisiert:', data.is_done);
                // Optional: Fortschrittsbalken aktualisieren (reload ist am einfachsten)
                // window.location.reload();
                // Oder besser: Funktion zum Neuberechnen des Balkens aufrufen (wenn vorhanden)
                updateProgressBar();
            } else {
                alert("Fehler: " + data.message);
                // Checkbox zurücksetzen, da es fehlschlug
                checkbox.checked = !checkbox.checked;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            checkbox.disabled = false;
            checkbox.checked = !checkbox.checked;
            alert("Ein technischer Fehler ist aufgetreten.");
        });
}

/**
 * Kleine Hilfsfunktion um den Fortschrittsbalken visuell anzupassen ohne Reload
 * (Funktioniert nur grob, zählt checked boxen auf der Seite)
 */
function updateProgressBar() {
    const checkboxes = document.querySelectorAll('.topic-checkbox');
    const total = checkboxes.length;
    let checked = 0;

    checkboxes.forEach(box => {
        if(box.checked) checked++;
    });

    const percent = total > 0 ? Math.round((checked / total) * 100) : 0;

    // Elemente im DOM suchen und updaten (IDs müssen in aufgaben.php existieren)
    const barFill = document.querySelector('.progress-fill');
    const textPercent = document.getElementById('progress-percent');
    const textSubtitle = document.getElementById('progress-subtitle');

    if(barFill) barFill.style.width = percent + '%';
    if(textPercent) textPercent.innerText = percent + '%';
    if(textSubtitle) textSubtitle.innerHTML = `<p>${checked} von ${total} Themen abgeschlossen</p>`;
}
