<html>

<head>
    <title>Yappy</title>
    <script type="module" src=https://bt-cdn-uat.yappycloud.com/v1/cdn/web-component-btn-yappy.js></script>
</head>

<body>

    <btn-yappy theme="blue"></btn-yappy>
</body>
<script>
    window.addEventListener("load", () => {
        const btnyappy = document.querySelector("btn-yappy");

        btnyappy.addEventListener("eventSuccess", (event) => {
            console.log("Transacción ejecutada: ", event.detail);
            window.location.href = "<?= base_url('app/v1/api/yappy_payment_status?status=success'); ?>";
        });

        btnyappy.addEventListener("eventError", (event) => {
            console.log("Transacción fallida: ", event.detail);
            window.location.href = "<?= base_url('app/v1/api/yappy_payment_status?status=failed'); ?>";
        });

        // btnyappy.addEventListener('eventClick', async () => {
        //     try {
        //         console.log('test');

        //         const params = {
        //             transactionId: "<?= $transaction_id; ?>",
        //             documentName: "<?= $documentName; ?>",
        //             token: "<?= $token; ?>",
        //         };
        //         btnyappy.eventPayment(params);
        //     } catch (error) {
        //         console.error('Error:', error);
        //     }
        // });

        // Automatically initiate payment on page load
        setTimeout(() => {
            try {
                console.log('Auto-initiating Yappy payment...');

                const params = {
                    transactionId: "<?= $transaction_id; ?>",
                    documentName: "<?= $documentName; ?>",
                    token: "<?= $token; ?>",
                };
                btnyappy.eventPayment(params);
            } catch (error) {
                console.error('Error auto-initiating payment:', error);
            }
        }, 1000); // Small delay to ensure component is fully loaded
    });
</script> 

</html>