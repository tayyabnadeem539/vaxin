<?php
/**
 * VAXIN — Parent Portal: AI Health Assistant
 * Evidence-based childhood immunization knowledge, scheduling guidance, and aftercare advice
 * STRICTLY EDUCATIONAL: No medical diagnosis or unsupported medical advice.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
check_role('parent');

$parent_id = $_SESSION['parent_id'] ?? 0;
$user_id   = $_SESSION['user_id']   ?? 0;

$page_title = 'AI Health Assistant — VAXIN';
$unread_count = get_unread_count($conn, $user_id);
require_once __DIR__ . '/../includes/parent_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge badge-teal px-2 py-1"><i class="bi bi-robot me-1"></i> AI Pediatric Assistant</span>
            <span class="badge badge-outline-teal px-2 py-1"><i class="bi bi-shield-check me-1"></i> WHO-EPI Aligned</span>
        </div>
        <h3 class="fw-bold mb-1 mt-2">VAXIN AI Health Assistant</h3>
        <p class="text-muted small mb-0">Trusted clinical guidance, after-vaccination care recommendations, and routine schedule advice for parents.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/parent/book.php" class="btn btn-teal btn-sm">
            <i class="bi bi-calendar2-plus me-1"></i> Book Appointment
        </a>
    </div>
</div>

<!-- Strict Clinical Disclaimer Notice -->
<div class="alert alert-warning border-0 d-flex gap-3 align-items-start mb-4" style="background: #fff8e6; border-left: 4px solid #f59e0b !important; border-radius: 8px;">
    <i class="bi bi-shield-exclamation fs-4 text-warning mt-1"></i>
    <div class="small">
        <strong class="d-block text-dark mb-1">Important Healthcare &amp; Safety Disclaimer:</strong>
        <span class="text-muted">
            The VAXIN AI Health Assistant provides evidence-based educational insights and childhood immunization guidelines aligned with official public health standards. 
            <strong>This tool does not provide medical diagnoses, clinical treatment plans, or emergency triage.</strong>
            Always consult your child's pediatrician or visit an emergency medical center if your baby exhibits high persistent fever (&gt;39&deg;C / 102.2&deg;F), continuous inconsolable crying for more than 3 hours, or severe allergic reactions.
        </span>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: Topic Categories & Quick Prompt Cards -->
    <div class="col-lg-4">
        <!-- Interactive Topic Filters -->
        <div class="vx-card p-3 mb-3">
            <h6 class="fw-bold mb-2 text-dark"><i class="bi bi-compass me-2 text-teal"></i>Explore Guidance Topics</h6>
            <div class="d-flex flex-column gap-1">
                <button type="button" class="btn btn-sm text-start py-2 px-3 rounded-2 vx-topic-btn active" data-topic="all">
                    <i class="bi bi-grid-fill me-2 text-teal"></i> All Health Topics
                </button>
                <button type="button" class="btn btn-sm text-start py-2 px-3 rounded-2 vx-topic-btn" data-topic="aftercare">
                    <i class="bi bi-bandaid me-2 text-teal"></i> Post-Vaccine Aftercare
                </button>
                <button type="button" class="btn btn-sm text-start py-2 px-3 rounded-2 vx-topic-btn" data-topic="schedules">
                    <i class="bi bi-calendar-check me-2 text-teal"></i> Schedules &amp; Missed Doses
                </button>
                <button type="button" class="btn btn-sm text-start py-2 px-3 rounded-2 vx-topic-btn" data-topic="safety">
                    <i class="bi bi-shield-lock me-2 text-teal"></i> Safety &amp; Myth Busting
                </button>
                <button type="button" class="btn btn-sm text-start py-2 px-3 rounded-2 vx-topic-btn" data-topic="preparation">
                    <i class="bi bi-card-checklist me-2 text-teal"></i> Clinic Visit Preparation
                </button>
            </div>
        </div>

        <!-- Common Question Shortcuts -->
        <div class="vx-card p-3">
            <h6 class="fw-bold mb-2 text-dark"><i class="bi bi-lightning-charge me-2 text-warning"></i>Popular Questions</h6>
            <div class="d-grid gap-2" id="vxSuggestedQuestions">
                <button class="btn btn-outline-secondary btn-sm text-start text-dark p-2 rounded-2 small vx-suggest-btn" data-query="mild_fever">
                    <i class="bi bi-chat-right-text me-1 text-teal"></i> How to manage mild fever after vaccination?
                </button>
                <button class="btn btn-outline-secondary btn-sm text-start text-dark p-2 rounded-2 small vx-suggest-btn" data-query="injection_swelling">
                    <i class="bi bi-chat-right-text me-1 text-teal"></i> Redness and swelling at the injection site?
                </button>
                <button class="btn btn-outline-secondary btn-sm text-start text-dark p-2 rounded-2 small vx-suggest-btn" data-query="missed_dose">
                    <i class="bi bi-chat-right-text me-1 text-teal"></i> What if we missed our child's vaccination date?
                </button>
                <button class="btn btn-outline-secondary btn-sm text-start text-dark p-2 rounded-2 small vx-suggest-btn" data-query="bathing_baby">
                    <i class="bi bi-chat-right-text me-1 text-teal"></i> Can I bathe my baby on vaccination day?
                </button>
                <button class="btn btn-outline-secondary btn-sm text-start text-dark p-2 rounded-2 small vx-suggest-btn" data-query="bcg_scar">
                    <i class="bi bi-chat-right-text me-1 text-teal"></i> Is the BCG scar normal? What should it look like?
                </button>
                <button class="btn btn-outline-secondary btn-sm text-start text-dark p-2 rounded-2 small vx-suggest-btn" data-query="pentavalent">
                    <i class="bi bi-chat-right-text me-1 text-teal"></i> What does Pentavalent (5-in-1) protect against?
                </button>
            </div>
        </div>
    </div>

    <!-- Right Column: Interactive Chat Interface -->
    <div class="col-lg-8">
        <div class="vx-card d-flex flex-column" style="height: 640px;">
            <!-- Chat Header -->
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-white rounded-top">
                <div class="d-flex align-items-center gap-2">
                    <div class="vx-ico" style="width:38px;height:38px;background:#eaf5f6;color:#147d8a;font-size:1.2rem;">
                        <i class="bi bi-robot"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-dark lh-sm">VAXIN Clinical Knowledge Engine</div>
                        <span class="small text-muted"><span class="badge bg-success p-1 rounded-circle me-1" style="width:8px;height:8px;display:inline-block;"></span> Active &middot; Verified Pediatric References</span>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="resetAssistant()">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Clear Chat
                </button>
            </div>

            <!-- Chat Scroll Area -->
            <div class="p-3 flex-grow-1 overflow-y-auto" id="chatStream" style="background:#f7f9fb; font-size:0.92rem;">
                <!-- Initial Assistant Message -->
                <div class="d-flex gap-2 mb-3">
                    <div class="vx-ico flex-shrink-0" style="width:32px;height:32px;background:#147d8a;color:#fff;font-size:0.95rem;border-radius:50%;">
                        <i class="bi bi-heart-pulse"></i>
                    </div>
                    <div class="p-3 rounded-3 shadow-sm bg-white border text-dark" style="max-width: 85%;">
                        <div class="fw-bold text-teal mb-1">Hello <?= htmlspecialchars($_SESSION['user_name'] ?? 'Parent') ?>!</div>
                        <p class="mb-2">I am your <strong>VAXIN AI Health Assistant</strong>. I can help guide you through your child's immunization schedule, what to expect before and after shots, normal mild symptoms, and essential aftercare routines.</p>
                        <p class="mb-0 text-muted small"><i class="bi bi-lightbulb me-1 text-warning"></i> Type a question below or tap any suggested topic to learn more.</p>
                    </div>
                </div>
            </div>

            <!-- Chat Input Form -->
            <div class="p-3 border-top bg-white rounded-bottom">
                <form id="assistantForm" onsubmit="handleUserSubmit(event)" class="d-flex gap-2">
                    <input type="text" 
                           id="userInput" 
                           class="form-control vx-input" 
                           placeholder="Type a vaccine question (e.g. fever, delayed shot, mild swelling)..." 
                           autocomplete="off" 
                           required>
                    <button type="submit" class="btn btn-teal px-4 d-flex align-items-center gap-1">
                        <span>Send</span> <i class="bi bi-send-fill"></i>
                    </button>
                </form>
                <div class="d-flex justify-content-between align-items-center mt-2 px-1">
                    <span class="small text-muted" style="font-size:0.75rem;">
                        <i class="bi bi-info-circle me-1"></i> Responses derived from WHO &amp; CDC pediatric immunization standards.
                    </span>
                    <span class="small text-teal" style="font-size:0.75rem;">Educational Only</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Comprehensive, verified clinical knowledge database for pediatric vaccination
const CLINICAL_KNOWLEDGE = {
    "mild_fever": {
        topic: "aftercare",
        title: "Mild Fever After Vaccination",
        content: `
            <p><strong>Is a mild fever normal?</strong><br>
            Yes. A low-grade fever (under 38.5&deg;C / 101.3&deg;F) within 24–48 hours is very common. It shows that your child's immune system is actively responding and building protective antibodies.</p>
            <strong>Recommended Home Care:</strong>
            <ul class="mb-2 ps-3">
                <li>Dress your baby in comfortable, light, breathable cotton clothing.</li>
                <li>Ensure adequate hydration: offer frequent breastfeeding or formula feeds.</li>
                <li>Apply a soft lukewarm (not cold or icy) damp cloth to the forehead if needed.</li>
                <li>Do NOT give aspirin to children or infants under any circumstances.</li>
                <li>If prescribed by your pediatrician, pediatric Paracetamol drops may be given according to exact weight.</li>
            </ul>
            <div class="p-2 rounded bg-light border border-warning small mt-2">
                <strong class="text-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i> When to seek immediate medical attention:</strong>
                <ul class="mb-0 ps-3">
                    <li>Fever exceeds 39&deg;C (102.2&deg;F) or persists longer than 48 hours.</li>
                    <li>Baby appears unusually lethargic, unresponsive, or refuses all fluids.</li>
                    <li>Continuous crying lasting more than 3 hours without calming.</li>
                </ul>
            </div>
        `
    },
    "injection_swelling": {
        topic: "aftercare",
        title: "Redness, Tenderness or Swelling at the Injection Site",
        content: `
            <p><strong>What causes injection site tenderness?</strong><br>
            Local inflammation is a normal physical response. A small lump, mild redness, or soreness at the thigh or arm injection site typically appears within hours and resolves within 2–4 days.</p>
            <strong>Recommended Care:</strong>
            <ul class="mb-2 ps-3">
                <li>Apply a clean, cool, damp cloth gently over the area for 10 minutes at a time to reduce discomfort.</li>
                <li>Do NOT vigorously rub, massage, or press the injection site.</li>
                <li>Avoid applying tight bandages, adhesive tapes, or herbal pastes over the puncture point.</li>
                <li>Dress the child in loose pants or sleeves to prevent friction.</li>
            </ul>
            <div class="p-2 rounded bg-light border border-warning small mt-2">
                <strong class="text-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i> Red Flag Warning:</strong> If the redness spreads significantly past 5cm, shows red streaks, or hot pus drains, have a doctor evaluate it immediately.
            </div>
        `
    },
    "missed_dose": {
        topic: "schedules",
        title: "Catch-up Strategy for Delayed or Missed Vaccines",
        content: `
            <p><strong>Did you miss your child's scheduled vaccine date? Don't panic!</strong><br>
            Life happens, and children occasionally get colds or families travel. The standard medical rule is: <strong>You do NOT have to restart the series from dose 1.</strong></p>
            <strong>Catch-up Principles:</strong>
            <ul class="mb-2 ps-3">
                <li>Vaccine doses already received remain recognized by the immune memory.</li>
                <li>Simply resume with the next pending dose as soon as possible.</li>
                <li>Book a catch-up slot directly via the <a href="book.php" class="text-teal fw-bold">Book Vaccine</a> page.</li>
                <li>Maintain the minimum recommended interval between successive doses (e.g., at least 4 weeks between multi-dose series like Pentavalent or OPV).</li>
            </ul>
            <p class="mb-0 text-muted small"><i class="bi bi-check-circle-fill text-teal me-1"></i> Your healthcare provider will update your child's record accurately upon administration.</p>
        `
    },
    "bathing_baby": {
        topic: "aftercare",
        title: "Bathing Your Baby on Vaccination Day",
        content: `
            <p><strong>Is it safe to bathe a child after vaccination?</strong><br>
            <strong>Yes, absolutely.</strong> Giving your baby a warm, gentle bath after vaccination is safe and often very soothing for mild post-shot muscle aches or fussiness.</p>
            <strong>Helpful Tips:</strong>
            <ul class="mb-2 ps-3">
                <li>Use lukewarm water — avoid hot water which might heighten skin sensitivity.</li>
                <li>Avoid scrubbing or aggressively washing the injection spot. Pat the area dry softly with a clean towel.</li>
                <li>If the child has a high fever or is shivering, postpone the bath and stick to sponge wiping.</li>
            </ul>
        `
    },
    "bcg_scar": {
        topic: "safety",
        title: "Understanding the BCG Vaccine Scar",
        content: `
            <p><strong>What is the normal progression of the BCG vaccine mark?</strong><br>
            The BCG vaccine is given at birth in the left upper arm to protect against severe tuberculosis meningitis. A distinct reaction is completely normal and expected:</p>
            <strong>Expected Timeline:</strong>
            <ol class="mb-2 ps-3">
                <li><strong>2 to 4 weeks:</strong> A small red papule (bump) appears at the injection site.</li>
                <li><strong>5 to 6 weeks:</strong> The bump may soften into a small blister or pustule and naturally break open.</li>
                <li><strong>8 to 12 weeks:</strong> A small shallow ulcer crusts over and gradually heals, leaving a permanent small round scar.</li>
            </ol>
            <strong>Care Instructions:</strong>
            <ul class="mb-0 ps-3">
                <li>Keep the area clean and dry. Normal washing during bath is fine.</li>
                <li>Do NOT apply antibiotic ointments, antiseptic lotions, or band-aids over it.</li>
                <li>Do NOT squeeze or pop the blister. It heals best when left open to the air.</li>
            </ul>
        `
    },
    "pentavalent": {
        topic: "schedules",
        title: "Pentavalent Vaccine (5-in-1 Protection)",
        content: `
            <p><strong>What is the Pentavalent vaccine and why is it essential?</strong><br>
            Pentavalent is a combination vaccine that protects your infant against 5 life-threatening childhood diseases in a single injection:</p>
            <ul class="mb-2 ps-3">
                <li><strong>Diphtheria:</strong> Serious throat infection causing breathing obstruction.</li>
                <li><strong>Pertussis (Whooping Cough):</strong> Severe bouts of coughing in infants.</li>
                <li><strong>Tetanus:</strong> Painful muscle spasms and lockjaw.</li>
                <li><strong>Hepatitis B:</strong> Chronic viral infection affecting the liver.</li>
                <li><strong>Haemophilus influenzae type b (Hib):</strong> Leading cause of meningitis and severe pneumonia.</li>
            </ul>
            <p class="mb-0"><strong>Recommended Schedule:</strong> 3 primary doses given at 6 weeks, 10 weeks, and 14 weeks of age.</p>
        `
    },
    "mild_cold": {
        topic: "preparation",
        title: "Can my baby get vaccinated if they have a mild cold or runny nose?",
        content: `
            <p><strong>Yes, in most cases mild illness is NOT a reason to delay.</strong><br>
            Children can safely receive their routine childhood vaccines if they have:</p>
            <ul class="mb-2 ps-3">
                <li>A mild cold, clear runny nose, or slight cough.</li>
                <li>Mild ear infection without high fever.</li>
                <li>Mild teething irritation or minor fussiness.</li>
            </ul>
            <div class="p-2 rounded bg-light border border-warning small mt-2">
                <strong class="text-danger"><i class="bi bi-pause-circle me-1"></i> When to postpone:</strong> If your child has a moderate to high fever (&gt;38.5&deg;C) or is visibly acutely ill with breathing difficulty or severe diarrhea, it is best to postpone until recovery.
            </div>
        `
    },
    "rotavirus": {
        topic: "schedules",
        title: "Rotavirus Oral Drops & Aftercare",
        content: `
            <p><strong>What is the Rotavirus vaccine?</strong><br>
            Rotavirus is an oral vaccine (drops into the mouth, no needle) that shields infants from severe rotaviral gastroenteritis, which can cause severe dehydrating diarrhea and vomiting.</p>
            <strong>Important Tips:</strong>
            <ul class="mb-2 ps-3">
                <li>Baby can be fed normally before and immediately after receiving oral drops.</li>
                <li>If the baby spits up a portion of the drops during administration, international guidelines advise not repeating the dose at the same visit unless instructed by the clinic.</li>
                <li>Always wash your hands thoroughly with soap and water after changing diapers during the first 10 days post-vaccination.</li>
            </ul>
        `
    },
    "preparation_tips": {
        topic: "preparation",
        title: "How to Prepare for Your Vaccination Visit",
        content: `
            <p><strong>Quick Checklist for a Smooth Clinic Visit:</strong></p>
            <ul class="mb-2 ps-3">
                <li><strong>Bring Documentation:</strong> Have your child's VAXIN Smart QR Card or Immunization Card ready on your phone.</li>
                <li><strong>Comfortable Clothes:</strong> Dress your child in two-piece clothing for quick thigh or arm access.</li>
                <li><strong>Feeding:</strong> Feed your baby 20-30 minutes before the visit so they are not hungry or fussy.</li>
                <li><strong>Soothing:</strong> Bring along a favorite swaddle, pacifier, or comfort toy. Breastfeeding immediately following the injection provides instant comforting analgesia.</li>
            </ul>
        `
    }
};

function selectKnowledgeKey(text) {
    const q = text.toLowerCase();
    if (q.includes('fever') || q.includes('temperature') || q.includes('hot') || q.includes('calpol') || q.includes('paracetamol')) {
        return 'mild_fever';
    }
    if (q.includes('swell') || q.includes('red') || q.includes('lump') || q.includes('bump') || q.includes('sore') || q.includes('pain') || q.includes('thigh')) {
        return 'injection_swelling';
    }
    if (q.includes('miss') || q.includes('late') || q.includes('delay') || q.includes('overdue') || q.includes('forgot')) {
        return 'missed_dose';
    }
    if (q.includes('bath') || q.includes('wash') || q.includes('water') || q.includes('shower')) {
        return 'bathing_baby';
    }
    if (q.includes('bcg') || q.includes('scar') || q.includes('tb') || q.includes('blister') || q.includes('pustule')) {
        return 'bcg_scar';
    }
    if (q.includes('penta') || q.includes('5-in-1') || q.includes('dpt') || q.includes('hepatitis') || q.includes('hib')) {
        return 'pentavalent';
    }
    if (q.includes('cold') || q.includes('cough') || q.includes('runny') || q.includes('sick') || q.includes('ill')) {
        return 'mild_cold';
    }
    if (q.includes('rota') || q.includes('diarrhea') || q.includes('drops') || q.includes('spit')) {
        return 'rotavirus';
    }
    if (q.includes('prep') || q.includes('visit') || q.includes('checklist') || q.includes('bring') || q.includes('ready')) {
        return 'preparation_tips';
    }
    return null;
}

function appendMessage(sender, htmlContent) {
    const stream = document.getElementById('chatStream');
    const msgDiv = document.createElement('div');
    msgDiv.className = 'd-flex gap-2 mb-3 ' + (sender === 'user' ? 'justify-content-end' : '');
    
    if (sender === 'bot') {
        msgDiv.innerHTML = `
            <div class="vx-ico flex-shrink-0" style="width:32px;height:32px;background:#147d8a;color:#fff;font-size:0.95rem;border-radius:50%;">
                <i class="bi bi-heart-pulse"></i>
            </div>
            <div class="p-3 rounded-3 shadow-sm bg-white border text-dark" style="max-width: 85%;">
                ${htmlContent}
            </div>
        `;
    } else {
        msgDiv.innerHTML = `
            <div class="p-3 rounded-3 shadow-sm text-white" style="background:#147d8a; max-width: 80%;">
                ${htmlContent}
            </div>
            <div class="vx-ico flex-shrink-0" style="width:32px;height:32px;background:#172238;color:#fff;font-size:0.95rem;border-radius:50%;">
                <i class="bi bi-person"></i>
            </div>
        `;
    }
    
    stream.appendChild(msgDiv);
    stream.scrollTop = stream.scrollHeight;
}

function handleUserSubmit(e) {
    e.preventDefault();
    const input = document.getElementById('userInput');
    const query = input.value.trim();
    if (!query) return;
    
    appendMessage('user', document.createTextNode(query).textContent);
    input.value = '';
    
    // Simulate AI thinking and retrieve clinical response
    setTimeout(() => {
        const key = selectKnowledgeKey(query);
        if (key && CLINICAL_KNOWLEDGE[key]) {
            const item = CLINICAL_KNOWLEDGE[key];
            const responseHtml = `
                <div class="fw-bold text-teal mb-1"><i class="bi bi-patch-check-fill me-1"></i> ${item.title}</div>
                <div>${item.content}</div>
            `;
            appendMessage('bot', responseHtml);
        } else {
            const defaultHtml = `
                <div class="fw-bold text-teal mb-1"><i class="bi bi-info-circle-fill me-1"></i> Pediatric Immunization Guidance</div>
                <p>Thank you for your question regarding <em>"${escapeHtml(query)}"</em>.</p>
                <p>According to WHO &amp; CDC childhood guidelines, keeping up with designated vaccination milestones gives infants critical immunity against serious pediatric illnesses.</p>
                <strong>Helpful Next Steps:</strong>
                <ul class="mb-2 ps-3">
                    <li>Check your child's customized timeline under <a href="schedule.php" class="text-teal fw-bold">Vaccination Timeline</a>.</li>
                    <li>If you have specific clinical concerns about medications or acute symptoms, please consult your registered hospital pediatrician.</li>
                    <li>You can also browse common topics using the sidebar filters on the left.</li>
                </ul>
                <div class="small text-muted"><i class="bi bi-shield-lock me-1"></i> Always contact emergency pediatric services for sudden high fever or severe lethargy.</div>
            `;
            appendMessage('bot', defaultHtml);
        }
    }, 400);
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.innerText = text;
    return div.innerHTML;
}

function resetAssistant() {
    const stream = document.getElementById('chatStream');
    stream.innerHTML = `
        <div class="d-flex gap-2 mb-3">
            <div class="vx-ico flex-shrink-0" style="width:32px;height:32px;background:#147d8a;color:#fff;font-size:0.95rem;border-radius:50%;">
                <i class="bi bi-heart-pulse"></i>
            </div>
            <div class="p-3 rounded-3 shadow-sm bg-white border text-dark" style="max-width: 85%;">
                <div class="fw-bold text-teal mb-1">Chat Cleared</div>
                <p class="mb-0 text-muted small">Ask any question below or select from the clinical topics on the left.</p>
            </div>
        </div>
    `;
}

// Bind Suggested Buttons
document.querySelectorAll('.vx-suggest-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const queryKey = this.dataset.query;
        if (CLINICAL_KNOWLEDGE[queryKey]) {
            const item = CLINICAL_KNOWLEDGE[queryKey];
            appendMessage('user', this.innerText.trim());
            setTimeout(() => {
                const responseHtml = `
                    <div class="fw-bold text-teal mb-1"><i class="bi bi-patch-check-fill me-1"></i> ${item.title}</div>
                    <div>${item.content}</div>
                `;
                appendMessage('bot', responseHtml);
            }, 300);
        }
    });
});

// Topic Filter Buttons
document.querySelectorAll('.vx-topic-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.vx-topic-btn').forEach(b => b.classList.remove('active', 'btn-teal'));
        this.classList.add('active');
        const topic = this.dataset.topic;
        
        const container = document.getElementById('vxSuggestedQuestions');
        container.innerHTML = '';
        
        for (const [key, item] of Object.entries(CLINICAL_KNOWLEDGE)) {
            if (topic === 'all' || item.topic === topic) {
                const b = document.createElement('button');
                b.className = 'btn btn-outline-secondary btn-sm text-start text-dark p-2 rounded-2 small vx-suggest-btn';
                b.dataset.query = key;
                b.innerHTML = `<i class="bi bi-chat-right-text me-1 text-teal"></i> ${item.title}`;
                b.onclick = function() {
                    appendMessage('user', item.title);
                    setTimeout(() => {
                        appendMessage('bot', `
                            <div class="fw-bold text-teal mb-1"><i class="bi bi-patch-check-fill me-1"></i> ${item.title}</div>
                            <div>${item.content}</div>
                        `);
                    }, 300);
                };
                container.appendChild(b);
            }
        }
    });
});
</script>

<style>
.vx-topic-btn {
    border: 1px solid #e5eaf0;
    background: #fff;
    color: #172238;
    transition: all 0.2s ease;
}
.vx-topic-btn:hover, .vx-topic-btn.active {
    background: #eaf5f6 !important;
    color: #147d8a !important;
    border-color: #147d8a !important;
    font-weight: 600;
}
.vx-suggest-btn {
    border: 1px solid #e5eaf0;
    background: #ffffff;
    transition: all 0.2s ease;
}
.vx-suggest-btn:hover {
    background: #f7f9fb;
    border-color: #147d8a;
    color: #147d8a !important;
}
</style>

<?php require_once __DIR__ . '/../includes/parent_footer.php'; ?>
