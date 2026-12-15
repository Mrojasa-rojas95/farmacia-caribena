<footer class="pie">
    <div class="contenedor pie-columnas">
        <div>
            <img src="<?= $base ?>img/logo.png" alt="Logo" class="pie-logo">
            <p><?= t('pie_texto') ?></p>
            <div class="redes">
                <a href="https://facebook.com/FarmaciaCaribena" target="_blank">Facebook</a>
                <a href="https://instagram.com/farmaciacaribena" target="_blank">Instagram</a>
            </div>
        </div>
        <div>
            <h4><?= t('pie_navegacion') ?></h4>
            <a href="<?= $base ?>index.php"><?= t('nav_inicio') ?></a>
            <a href="<?= $base ?>productos.php"><?= t('nav_productos') ?></a>
            <a href="<?= $base ?>acerca-de.php"><?= t('nav_acerca') ?></a>
            <a href="<?= $base ?>contacto.php"><?= t('nav_contacto') ?></a>
        </div>
        <div>
            <h4><?= t('nav_contacto') ?></h4>
            <p>📍 <?= t('direccion') ?></p>
            <p>📞 2758-1991</p>
            <p>💬 WhatsApp 6180-9890</p>
            <p>✉️ farmaciascaribena@gmail.com</p>
        </div>
        <div>
            <h4><?= t('horario_titulo') ?></h4>
            <p><?= t('horario') ?></p>
            <h4><?= t('metodos_pago') ?></h4>
            <p><?= t('pago_efectivo') ?> · <?= t('pago_tarjeta') ?> · SINPE Móvil</p>
        </div>
    </div>
    <p class="pie-final">© 2026 Farmacia Caribeña</p>
</footer>

<!-- Botón flotante de WhatsApp (llamada a la acción) -->
<a href="#" class="whatsapp-flotante js-whatsapp" data-producto="" aria-label="WhatsApp">💬</a>

<script>const MENSAJE_WA = "<?= t('wa_mensaje') ?>";</script>
<script src="<?= $base ?>js/whatsapp.js"></script>
<script src="<?= $base ?>js/menu.js"></script>
</body>
</html>
