## Project Structure

```

COMMISSION ENGINE

Vue Frontend
      |
REST API
      |
Controllers
      |
Formula Engine / Services
      |
MySQL


-----------------------------------------------------------------------------------


│
├── DATABASE (MySQL)
│   ├── formulas
│   │   id, name, description, timestamps
│   │
│   ├── formula_versions
│   │   id, formula_id (FK), version_number,
│   │   expression (text), variables_used (json),
│   │   is_active (bool), activated_at
│   │
│   ├── calculated_variables
│   │   id, formula_version_id (FK), name,
│   │   expression, depends_on (json),
│   │   calculation_order (int, nullable)
│   │
│   ├── contracts
│   │   id, customer_name, annual_usage,
│   │   contract_value, contract_length,
│   │   risk_score, timestamps
│   │
│   ├── commission_calculations
│   │   id, contract_id (FK), formula_version_id (FK),
│   │   input_values (json), calculation_steps (json),
│   │   result (decimal), calculated_at
│   │
│   └── simulation_results
│       id, formula_version_id (FK), job_id,
│       affected_contracts, old_total, new_total,
│       difference, status, created_at
│
├── BACKEND (Laravel)
│   │
│   ├── app/Services/FormulaEngine/
│   │   ├── Tokenizer.php          (string → tokens)
│   │   ├── Parser.php             (tokens → expression tree)
│   │   ├── Evaluator.php          (tree + values → result + steps)
│   │   └── DependencyResolver.php (cycle detection + sort order)
│   │
│   ├── app/Models/
│   │   Formula, FormulaVersion, CalculatedVariable,
│   │   Contract, CommissionCalculation, SimulationResult
│   │
│   ├── app/Http/Controllers/
│   │   FormulaController      (CRUD + activate)
│   │   ContractController     (list + calculate)
│   │   SimulationController   (trigger + poll result)
│   │
│   ├── app/Jobs/
│   │   SimulateFormulaImpact.php
│   │   (runs in background, never writes to commission_calculations)
│   │
│   └── routes/api.php
│       POST   /formulas
│       POST   /formulas/{id}/versions
│       POST   /formula-versions/{id}/activate
│       GET    /contracts
│       POST   /contracts/{id}/calculate/{formulaId}
│       GET    /contracts/{id}/calculations
│       POST   /formula-versions/{id}/simulate
│       GET    /simulations/{id}
│
├── FRONTEND (Vue 3, Composition API)
│   └── resources/js/App.vue
│       ├── Formulas tab    (create formula, add versions, activate)
│       ├── Calculator tab  (pick contract, calculate, see breakdown)
│       ├── Simulation tab  (run what-if, see old/new/difference)
│       └── Audit Trail tab (full history of every calculation)
│
└── TESTS (PHPUnit)
    └── tests/Unit/
        ├── EvaluatorTest.php          (9 tests, no database needed)
        └── DependencyResolverTest.php (4 tests, no database needed)
        Total: 14 passing tests
```