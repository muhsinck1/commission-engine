// parse once outside the loop — no need to re-parse for every contract
$newTree = $parser->parse($tokenizer->tokenize($newVersion->expression));
$oldTree = $oldVersion
    ? $parser->parse($tokenizer->tokenize($oldVersion->expression))
    : null;

foreach ($contracts as $contract) {
    $inputs = [
        'AnnualUsage' => $contract->annual_usage,
        'ContractValue' => $contract->contract_value,
        'ContractLength' => $contract->contract_length,
        'RiskScore' => $contract->risk_score,
    ];

    // run the new formula — in memory only, nothing gets saved here
    $newResult = $evaluator->evaluate($newTree, $inputs);
    $newTotal += $newResult['result'];

    // run the old formula too, so we can compare
    if ($oldTree) {
        $oldResult = $evaluator->evaluate($oldTree, $inputs);
        $oldTotal += $oldResult['result'];
    }
}