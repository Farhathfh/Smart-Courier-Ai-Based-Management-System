    <div id="appToastHost" class="toast-container position-fixed top-0 end-0 p-3"></div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="/Smart Courier/assets/js/main.js"></script>
<?php
if (!empty($GLOBALS['SMART_COURIER_BODY_SCRIPTS'])) {
    echo $GLOBALS['SMART_COURIER_BODY_SCRIPTS'];
    unset($GLOBALS['SMART_COURIER_BODY_SCRIPTS']);
}
?>
</body>
</html>
