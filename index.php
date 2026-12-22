<?php
function calculateElectricity(float $voltage, float $current, float $rateInSen, int $hours): array
{
    $powerKw = ($voltage * $current) / 1000;
    $energyKwh = $powerKw * $hours;
    $rateInRm = $rateInSen / 100;

    return [
        'powerKw' => $powerKw,
        'energyKwh' => $energyKwh,
        'rateInRm' => $rateInRm,
        'chargeRm' => $energyKwh * $rateInRm,
    ];
}

$fields = [
    'voltage' => 'Voltage (V)',
    'current' => 'Current (A)',
    'rate' => 'Eletricity tariff (sen/kWh)',
];

$values = array_fill_keys(array_keys($fields), '');
$inputs = [];
$rows = [];
$error = ''; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $name => $label) {
        $submitted = $_POST[$name] ?? '';
        $values[$name] = is_string($submitted) ? trim($submitted) : '';
        $value = filter_var($values[$name], FILTER_VALIDATE_FLOAT);

        if ($value === false || !is_finite($value) || $value < 0) {
            $error = 'Enter a valid number of zero or more in each field.';
            continue;
        }

        $inputs[$name] = $value;
    }

    if ($error === '') {
        for ($hour = 1; $hour <= 24; $hour++) {
            $rows[$hour] = calculateElectricity(
                $inputs['voltage'],
                $inputs['current'],
                $inputs['rate'],
                $hour
            );
        }

        if (!is_finite($rows[24]['energyKwh']) || !is_finite($rows[24]['chargeRm'])) {
            $error = 'The values are too large to calculate. Enter smaller numbers.';
            $rows = [];
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Electricity Calculator</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css"
      rel="stylesheet"
      integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX"
      crossorigin="anonymous">

<style>
    .utility-header {
        background-color: #143a67;
        border-bottom: 4px solid #c52e3d;
    }

    .daily-estimate {
        background-color: #edf4fc;
        color: #143a67;
    }
</style>

</head>
<body class="bg-body-tertiary">
    <header class="utility-header text-white py-4">
        <div class="container"
            <h1 class="h2 mb-1">Electricity Cost Calculator</h1>
            <p class="mb-0">Estimate your energy use and cost for up to 24 hours.</p>
        </div>
    </header>

    <main class="container py-4">
        <div class="row g-4 align-items-start">
            <section class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3">Enter your values</h2>

                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger" role="alert">
                                <?= $error ?>
                            </div>
                        <?php endif; ?>

                        <form method="post">
                            <?php foreach ($fields as $name => $label): ?>
                                <div class="mb-3">
                                    <label class="form-label" for="<?= $name ?>">
                                        <?= $label ?>
                                    </label>
                                    <input class="form-control" type="number"
                                           id="<?= $name ?>" name="<?= $name ?>"
                                           min="0" step="any" required
                                           value="<?= htmlspecialchars($values[$name], ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                            <?php endforeach; ?>

                            <button class="btn btn-danger w-100" type="submit">
                                Calculate
                            </button>
                        </form>
                    </div>
                </div>
            </section>

            <?php if ($rows !== []): ?>
                <section class="col-lg-8">
                    <div class="card shadow-sm">
                        <div class="card-body p-4">
                            <h2 class="h5 mb-3">Estimated cost</h2>

                           <div class="row g-3 mb-3">

                        <div class="col-sm-4">
                            <div class="border rounded p-3 h-100">
                                <div>Power draw</div>
                                <strong class="fs-5">
                                    <?= number_format($rows[1]['powerKw'] * 1000, 2) ?> W
                                </strong>
                            </div>
                        </div>

                        <div class="col-sm-4">
                            <div class="border rounded p-3 h-100">
                                <div>Cost for 1 hour</div>
                                <strong class="fs-5">
                                    RM <?= number_format($rows[1]['chargeRm'], 2) ?>
                                </strong>
                            </div>
                        </div>

                        <div class="col-sm-4">
                            <div class="daily-estimate rounded p-3 h-100">
                                <div>Cost for 24 hours</div>
                                <strong class="fs-5">
                                    RM <?= number_format($rows[24]['chargeRm'], 2) ?>
                                </strong>
                            </div>
                        </div>
                    </div>

                    <p class="small text-body-secondary mb-3">
                        Estimates assume continuous use at the same power and tariff.
                    </p>

                            <div class="table-responsive">
                                <table class="table table-striped mb-0">
                                    <caption>Cumulative energy use and cost by hour</caption>
                                    <thead class="table-light">
                                        <tr>
                                            <th scope="col">Hour</th>
                                            <th scope="col" class="text-end">Energy (kWh)</th>
                                            <th scope="col" class="text-end">Cumulative cost (RM)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($rows as $hour => $result): ?>
                                            <tr>
                                                <th scope="row"><?= $hour ?></th>
                                                <td class="text-end">
                                                    <?= number_format($result['energyKwh'], 5) ?>
                                                </td>
                                                <td class="text-end">
                                                    <?= number_format($result['chargeRm'], 2) ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
