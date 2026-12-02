</main>

<style>
/* =========================================================
   FOOTER
   Full Width Warm SPMB Theme
   ========================================================= */

.ppdb-site-footer {
    position: relative;
    width: 100%;
    overflow: hidden;
    margin-top: 0;

    border-top: 1px solid #D9D1BF;

    background: #2F4538;
    color: #DCE5DE;
}

.ppdb-site-footer::before {
    content: "";

    position: absolute;
    left: 0;
    right: 0;
    top: 0;

    height: 4px;

    background: #3F7E52;
}


/* =========================================================
   CONTAINER
   ========================================================= */

.ppdb-footer-container {
    width: 100%;
    max-width: none;

    margin: 0;

    padding-left: 30px;
    padding-right: 30px;

    box-sizing: border-box;
}


/* =========================================================
   MAIN FOOTER
   ========================================================= */

.ppdb-footer-main {
    display: grid;

    grid-template-columns:
        minmax(0, 1fr)
        minmax(0, 1fr);

    gap: 40px;

    padding: 42px 0 36px;
}


/* =========================================================
   BRAND / IDENTITAS SEKOLAH
   ========================================================= */

.ppdb-footer-brand {
    display: flex;
    align-items: flex-start;

    gap: 14px;

    min-width: 0;
}

.ppdb-footer-logo {
    width: 48px;
    height: 48px;

    flex: 0 0 48px;

    padding: 0 !important;
    overflow: hidden;

    border: 1px solid rgba(255,255,255,.14);
    border-radius: 13px;

    background: rgba(255,255,255,.08);
}

.ppdb-footer-logo img {
    width: 100% !important;
    height: 100% !important;
    max-width: none !important;

    object-fit: cover !important;
    border-radius: inherit;
    display: block;
}

.ppdb-footer-brand-info {
    min-width: 0;
}

.ppdb-footer-brand strong {
    display: block;

    margin: 1px 0 6px;

    color: #FFFDF8;

    font-family: "Fraunces", Georgia, serif;

    font-size: 20px;
    line-height: 1.2;
}

.ppdb-footer-brand p {
    margin: 0;

    color: #C5D2C8;

    font-size: 11px;
    line-height: 1.65;
}

.ppdb-footer-brand p + p {
    margin-top: 4px;
}


/* =========================================================
   INFORMASI SPMB (DI ATUR DI SINI UNTUK DESKTOP)
   ========================================================= */

.ppdb-footer-contact {
    width: 245px;
    max-width: 100%;

    margin-left: auto;
    justify-self: end;

    min-width: 0;

    padding-left: 16px;

    border-left: 1px solid rgba(255,255,255,.13);

    box-sizing: border-box;
}

.ppdb-footer-heading {
    margin: 1px 0 15px;

    color: #FFFDF8;

    font-size: 11px;
    font-weight: 800;

    letter-spacing: .08em;

    text-transform: uppercase;
}

.ppdb-footer-contact-list {
    display: grid;

    gap: 11px;
}

.ppdb-footer-contact-item {
    display: flex;

    align-items: flex-start;

    gap: 8px;

    color: #C5D2C8;
    text-decoration: none;

    font-size: 11px;
    line-height: 1.6;
    white-space: nowrap;

    transition: color .2s ease;
}

.ppdb-footer-contact-item:hover {
    color: #FFFDF8;
}

.ppdb-footer-contact-item svg {
    width: 16px;
    height: 16px;

    flex: 0 0 16px;

    margin-top: 1px;

    color: #AFC5B2;
}


/* =========================================================
   FOOTER BOTTOM
   ========================================================= */

.ppdb-footer-bottom {
    display: grid;

    grid-template-columns:
        minmax(0, 1fr)
        minmax(0, 1fr);

    gap: 40px;

    align-items: center;

    padding: 16px 0 18px;

    border-top: 1px solid rgba(255,255,255,.10);
}

.ppdb-footer-bottom p {
    margin: 0;

    color: #AEBDB1;

    font-size: 10px;

    line-height: 1.5;
}

/* PORTAL DI KANAN */

.ppdb-footer-note {
    display: inline-flex;

    align-items: center;

    width: auto;
    max-width: 100%;

    justify-self: end;

    gap: 6px;

    box-sizing: border-box;

    white-space: nowrap;
}

.ppdb-footer-note svg {
    width: 13px;
    height: 13px;

    flex: 0 0 13px;

    color: #AFC5B2;
}


/* =========================================================
   DESKTOP LEBIH LEBAR
   ========================================================= */

@media (min-width: 1200px) {

    .ppdb-footer-container {
        padding-left: 42px;
        padding-right: 42px;
    }

    .ppdb-footer-main {
        grid-template-columns:
            minmax(0, 1fr)
            minmax(0, 1fr);

        gap: 80px;
    }

    .ppdb-footer-bottom {
        gap: 80px;
    }
}


/* =========================================================
   TABLET & HP (MOBILE UPGRADE)
   ========================================================= */

@media (max-width: 760px) {

    .ppdb-site-footer {
        background:
            radial-gradient(circle at top right, rgba(63, 126, 82, 0.32), transparent 62%),
            #2F4538;
    }

    .ppdb-footer-container {
        width: 100%;

        padding-left: 20px;
        padding-right: 20px;
    }

    .ppdb-footer-main {
        grid-template-columns: 1fr;

        gap: 22px;

        padding: 32px 0 24px;
    }

    .ppdb-footer-brand {
        gap: 14px;
    }

    .ppdb-footer-brand-info p:first-of-type {
        color: #E7EFE9;
        font-weight: 500;
    }

    .ppdb-footer-brand p {
        font-size: 12.5px;
        line-height: 1.55;
    }

    /* Card modern untuk Informasi SPMB */
    .ppdb-footer-contact {
        width: 100%;

        margin-left: 0;
        justify-self: stretch;

        padding: 18px;

        border: 1px solid rgba(255,255,255,.12);
        border-radius: 16px;

        background: rgba(255,255,255,.05);
        box-shadow: 0 8px 24px rgba(0,0,0,.12);
    }

    .ppdb-footer-heading {
        margin-bottom: 12px;
        font-size: 11px;
        color: #AFC5B2;
    }

    .ppdb-footer-contact-list {
        gap: 10px;
    }

    /* Tombol pil yang nyaman disentuh di HP */
    .ppdb-footer-contact-item {
        align-items: center;

        padding: 11px 14px;

        border: 1px solid rgba(255,255,255,.08);
        border-radius: 12px;

        background: rgba(255,255,255,.06);
        color: #F3F7F4;

        font-size: 12.5px;
        white-space: normal;

        transition: transform .15s ease, background .2s ease;
    }

    .ppdb-footer-contact-item:active {
        transform: scale(.985);
        background: rgba(255,255,255,.12);
    }

    .ppdb-footer-contact-item svg {
        width: 18px;
        height: 18px;

        flex: 0 0 18px;

        margin-top: 0;

        color: #9FD1AC;
    }

    /* Footer bottom rata tengah + badge pil */
    .ppdb-footer-bottom {
        grid-template-columns: 1fr;

        gap: 12px;

        justify-items: center;
        text-align: center;

        padding: 18px 0 calc(20px + env(safe-area-inset-bottom));
    }

    .ppdb-footer-bottom p {
        font-size: 11.5px;
    }

    .ppdb-footer-note {
        width: auto;
        justify-self: center;

        padding: 6px 13px;

        border: 1px solid rgba(175,197,178,.22);
        border-radius: 999px;

        background: rgba(63,126,82,.35);
        color: #DCE5DE;

        font-size: 11px;
    }
}


/* =========================================================
   HP KECIL
   ========================================================= */

@media (max-width: 480px) {

    .ppdb-footer-container {
        padding-left: 16px;
        padding-right: 16px;
    }

    .ppdb-footer-brand {
        gap: 12px;
    }

    .ppdb-footer-logo {
        width: 46px;
        height: 46px;

        flex-basis: 46px;
    }

    .ppdb-footer-logo img {
        width: 100% !important;
        height: 100% !important;
    }

    .ppdb-footer-brand strong {
        font-size: 18.5px;
    }

    .ppdb-footer-brand p {
        font-size: 12px;
    }

    .ppdb-footer-contact {
        padding: 16px;
        border-radius: 14px;
    }

    .ppdb-footer-contact-item {
        padding: 10px 12px;
        font-size: 12px;
    }
}
</style>


<footer class="site-footer ppdb-site-footer">

    <div class="ppdb-footer-container">

        <!-- =================================================
             MAIN FOOTER
             ================================================= -->

        <div class="ppdb-footer-main">


            <!-- =================================================
                 IDENTITAS SEKOLAH
                 ================================================= -->

            <div class="ppdb-footer-brand">

                <div class="ppdb-footer-logo">

                    <img
                        src="<?= $cssBase ?? '' ?>images/logo.png"
                        alt="Logo TK Harapan Bunda"
                    >

                </div>


                <div class="ppdb-footer-brand-info">

                    <strong>
                        TK Harapan Bunda
                    </strong>

                    <p>
                        Belajar, bermain, berkarakter
                    </p>

                    <p>
                        Jl. H. Misan I No.7 RT.02/04 Kukusan,
                        Beji Depok 164225
                    </p>

                </div>

            </div>


            <!-- =================================================
                 INFORMASI SPMB
                 ================================================= -->

            <div class="ppdb-footer-contact">

                <div class="ppdb-footer-heading">
                    Informasi SPMB
                </div>


                <div class="ppdb-footer-contact-list">


                    <!-- WA BUNDA TIEN -->

                    <a href="https://wa.me/6281999498830" target="_blank" rel="noopener" class="ppdb-footer-contact-item">

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >

                            <path
                                d="M22 16.92v3a2 2 0 0 1-2.18 2
                                19.79 19.79 0 0 1-8.63-3.07
                                19.5 19.5 0 0 1-6-6
                                19.79 19.79 0 0 1-3.07-8.67
                                A2 2 0 0 1 4.11 2h3
                                a2 2 0 0 1 2 1.72
                                12.84 12.84 0 0 1 .7 2.81
                                2 2 0 0 1-.45 2.11L8.09 9.91
                                a16 16 0 0 0 6 6l1.27-1.27
                                a2 2 0 0 1 2.11-.45
                                12.84 12.84 0 0 1 2.81.7
                                A2 2 0 0 1 22 16.92z"
                            />

                        </svg>


                        <span>
                            WA: 0819-9949-8830 (Bunda Tien)
                        </span>

                    </a>


                    <!-- WA BUNDA NOEY -->

                    <a href="https://wa.me/6282112936464" target="_blank" rel="noopener" class="ppdb-footer-contact-item">

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >

                            <path
                                d="M22 16.92v3a2 2 0 0 1-2.18 2
                                19.79 19.79 0 0 1-8.63-3.07
                                19.5 19.5 0 0 1-6-6
                                19.79 19.79 0 0 1-3.07-8.67
                                A2 2 0 0 1 4.11 2h3
                                a2 2 0 0 1 2 1.72
                                12.84 12.84 0 0 1 .7 2.81
                                2 2 0 0 1-.45 2.11L8.09 9.91
                                a16 16 0 0 0 6 6l1.27-1.27
                                a2 2 0 0 1 2.11-.45
                                12.84 12.84 0 0 1 2.81.7
                                A2 2 0 0 1 22 16.92z"
                            />

                        </svg>


                        <span>
                            WA: 0821-1293-6464 (Bunda Noey)
                        </span>

                    </a>


                    <!-- EMAIL -->

                    <a href="mailto:spmb@tkharapanbunda.sch.id" class="ppdb-footer-contact-item">

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >

                            <rect
                                x="3"
                                y="5"
                                width="18"
                                height="14"
                                rx="2"
                            />

                            <path
                                d="m3 7 9 6 9-6"
                            />

                        </svg>


                        <span>
                            spmb@tkharapanbunda.sch.id
                        </span>

                    </a>

                </div>

            </div>

        </div>


        <!-- =================================================
             FOOTER BOTTOM
             ================================================= -->

        <div class="ppdb-footer-bottom">


            <!-- KIRI -->

            <p>
                © <?= date('Y') ?> TK Harapan Bunda.
                Semua hak dilindungi.
            </p>


            <!-- KANAN -->

            <p class="ppdb-footer-note">

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >

                    <path
                        d="M12 3 4 7v5c0 5 3.5 8 8 9
                        4.5-1 8-4 8-9V7l-8-4Z"
                    />

                    <path
                        d="m9 12 2 2 4-4"
                    />

                </svg>


                Portal SPMB TK Harapan Bunda

            </p>

        </div>

    </div>

</footer>


<script src="<?= $cssBase ?? '' ?>assets/js/script.js"></script>

</body>
</html>
