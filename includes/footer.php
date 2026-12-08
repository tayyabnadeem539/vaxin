<footer class="mt-auto border-top py-5 vx-footer-pro" style="background: #111A30 !important; border-color: rgba(255,255,255,0.08) !important;">
    <div class="container-fluid px-lg-5">
        <div class="row g-4 mb-5">
            <!-- Brand & Mission Column -->
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center mb-3">
                    <div class="d-flex align-items-center justify-content-center me-2" style="width: 34px; height: 34px; border-radius: 8px; background: linear-gradient(135deg, #43D1E5, #20BDD9);">
                        <i class="bi bi-shield-plus text-white fs-5"></i>
                    </div>
                    <span class="fs-4 text-white fw-bold">VAXIN</span>
                    <span class="fs-4 fw-bold" style="color: #20BDD9;">.</span>
                </div>
                <p class="small pe-lg-4 mb-4" style="line-height: 1.7; color: #94A3B8;">
                    A clinical-grade pediatric healthcare platform engineered to ensure timely childhood immunization, verifiable cold-chain traceability, and instant cryptographic digital certification for parents and healthcare providers.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge" style="background: rgba(32, 189, 217, 0.15); color: #43D1E5; border: 1px solid rgba(67, 209, 229, 0.35);">
                        <i class="bi bi-patch-check-fill me-1"></i> WHO Standard
                    </span>
                    <span class="badge" style="background: rgba(255, 255, 255, 0.08); color: #E2E8F0; border: 1px solid rgba(255, 255, 255, 0.15);">
                        <i class="bi bi-shield-lock-fill me-1"></i> 256-Bit SSL Encrypted
                    </span>
                </div>
            </div>

            <!-- Ecosystem Navigation Column -->
            <div class="col-lg-2 col-md-3 col-6">
                <h6 class="mb-3">Ecosystem</h6>
                <ul class="list-unstyled small mb-0 d-flex flex-column gap-2">
                    <li><a href="<?= BASE_URL ?>/#platform">Why Vaxin</a></li>
                    <li><a href="<?= BASE_URL ?>/#schedule">Vaccine Matrix</a></li>
                    <li><a href="<?= BASE_URL ?>/#process">How It Works</a></li>
                    <li><a href="<?= BASE_URL ?>/#facilities">Partner Centers</a></li>
                    <li><a href="<?= BASE_URL ?>/#insights">Health Insights</a></li>
                    <li><a href="<?= BASE_URL ?>/#faq">Platform FAQs</a></li>
                </ul>
            </div>

            <!-- Portals Column -->
            <div class="col-lg-2 col-md-3 col-6">
                <h6 class="mb-3">Secure Portals</h6>
                <ul class="list-unstyled small mb-0 d-flex flex-column gap-2">
                    <li><a href="<?= BASE_URL ?>/auth/login.php">Portal Sign In</a></li>
                    <li><a href="<?= BASE_URL ?>/auth/register_parent.php">Parent Registration</a></li>
                    <li><a href="<?= BASE_URL ?>/auth/register_hospital.php">Hospital Onboarding</a></li>
                    <li><a href="<?= BASE_URL ?>/parent/book.php">Quick Vaccination Booking</a></li>
                    <li><a href="<?= BASE_URL ?>/admin/index.php">Central Health Authority</a></li>
                </ul>
            </div>

            <!-- Support & Hotline Card Column -->
            <div class="col-lg-4 col-md-12">
                <div class="vx-footer-card">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="p-2 rounded-circle" style="background: rgba(32, 189, 217, 0.18); color: #43D1E5;">
                            <i class="bi bi-telephone-inbound-fill fs-5"></i>
                        </div>
                        <div>
                            <div class="text-white fw-bold small">Emergency & Clinical Support</div>
                            <div class="fw-bold" style="color: #43D1E5; font-size: 1.15rem;">+12 345 6789 0</div>
                        </div>
                    </div>
                    <p class="small mb-3" style="line-height: 1.6; color: #94A3B8;">
                        Our dedicated pediatric help desk is active Monday through Saturday, 8:00 AM – 8:00 PM for appointment inquiries and certificate verification support.
                    </p>
                    <div class="small d-flex align-items-center gap-2" style="color: #64748B;">
                        <i class="bi bi-envelope-at text-white-50"></i>
                        <span>support@vaxin-health.org</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="border-top pt-4 d-flex flex-wrap justify-content-between align-items-center small" style="border-color: rgba(255,255,255,0.08) !important; color: #64748B;">
            <div>&copy; <?= date('Y') ?> Vaxin Healthcare Infrastructure. All rights reserved. Authorized medical platform under WHO EPI protocols.</div>
            <div class="d-flex align-items-center gap-3 mt-2 mt-md-0">
                <span class="text-white-50">Status: <span class="fw-semibold" style="color: #43D1E5;"><i class="bi bi-circle-fill me-1" style="font-size: 0.55rem;"></i> Live Network Operational</span></span>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- If Public Homepage: Include Three.js, GSAP & ScrollTrigger -->
<?php if (basename($_SERVER['PHP_SELF']) === 'index.php' && !str_contains($_SERVER['PHP_SELF'], 'admin') && !str_contains($_SERVER['PHP_SELF'], 'hospital') && !str_contains($_SERVER['PHP_SELF'], 'parent')): ?>
<script src="https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<?php endif; ?>

</body>
</html>
