// Gérer le formulaire (ajout / modification)
// Ouvrir le formulaire pré-rempli au clic "Modifier"

document.addEventListener('DOMContentLoaded', () => {
// graphiQUE 
    const canvas = document.getElementById('chartGlycemie');
    if (canvas && CHART_DATA.labels.length > 0) {

        // Plugin maison
        const zoneCible = {
            id: 'zoneCible',
            beforeDraw(chart) {
                const { ctx, chartArea, scales } = chart;
                if (!chartArea) return;
                const yMin = scales.y.getPixelForValue(CHART_DATA.cibleMin);
                const yMax = scales.y.getPixelForValue(CHART_DATA.cibleMax);
                ctx.save();
                ctx.fillStyle = 'rgba(34,197,94,.10)';
                ctx.fillRect(chartArea.left, yMax, chartArea.width, yMin - yMax);
                ctx.restore();
            }
    };

     new Chart(canvas, {
            type: 'line',
            plugins: [zoneCible],
            data: {
                labels: CHART_DATA.labels,
                datasets: [{
                    label: 'Glycémie (mg/dL)',
                    data: CHART_DATA.values,
                    borderColor: '#80b186',
                    backgroundColor: 'rgba(59,107,255,.08)',
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: CHART_DATA.values.map(v => {
                        if (v < CHART_DATA.cibleMin) return '#ef4444';
                        if (v > CHART_DATA.cibleMax) return '#f59e0b';
                        return '#22c55e';
                    }),
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    borderWidth: 2,
                }]
            },
             options: {
                responsive: true,
                maintainAspectRatio: true,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label(ctx) {
                                const v = ctx.parsed.y;
                                let statut = 'Normal';
                                if (v < CHART_DATA.cibleMin) statut = '⬇ Bas';
                                else if (v > CHART_DATA.cibleMax) statut = '⬆ Élevé';
                                return `${v} mg/dL — ${statut}`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        min: 40,
                        suggestedMax: 200,
                        ticks: { font: { size: 11 } },
                        grid:  { color: '#f0f0f0' }
                    },
                    x: {
                        ticks: { font: { size: 11 } },
                        grid:  { display: false }
                    }
                }
            }

        });

    }

    // ouverture du formulaire 
    const formCard  = document.getElementById('formCard');
    const formTitle = document.getElementById('formTitle');
    const form      = document.getElementById('formMesure');
    const btnCancel = document.getElementById('btnCancel');
    const btnSubmit = document.getElementById('btnSubmit');
    const inputId   = document.getElementById('inputIdMesure');

    // Ouvrir formulaire vide
    document.querySelectorAll('.js-open-form').forEach(btn => {
        btn.addEventListener('click', () => {
            resetForm();
            formCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    // Pré-remplir formulaire pour modification
    document.querySelectorAll('.js-edit-mesure').forEach(btn => {
        btn.addEventListener('click', () => {
            const { id, valeur, contexte, heure, notes } = btn.dataset;

            inputId.value = id;
            document.getElementById('valeur').value = valeur;
            document.getElementById('heure').value  = heure;
            document.getElementById('notes').value  = notes;

            // Coche le bon radio contexte
            document.querySelectorAll('[name="contexte"]').forEach(r => {
                r.checked = (r.value === contexte);
            });

            formTitle.textContent = '✏ Modifier la mesure';
            btnSubmit.textContent  = 'Enregistrer la modification';
            btnCancel.style.display = 'block';
            form.action = 'glycemia.php';

            formCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    // Annuler modification
    if (btnCancel) {
        btnCancel.addEventListener('click', resetForm);
    }

    function resetForm() {
        form.reset();
        inputId.value            = '';
        document.getElementById('heure').value = new Date().toTimeString().slice(0, 5);
        formTitle.textContent    = '+ Ajouter une mesure';
        btnSubmit.textContent    = 'Enregistrer la mesure';
        btnCancel.style.display  = 'none';
        form.action              = 'glycemia.php';
    }

    // la validation du coté client
    form.addEventListener('submit', e => {
        const v = parseInt(document.getElementById('valeur').value, 10);
        if (isNaN(v) || v < 20 || v > 600) {
            e.preventDefault();
            alert('Valeur glycémique invalide (doit être entre 20 et 600 mg/dL).');
        }
    });



});