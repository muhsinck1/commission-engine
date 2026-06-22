# Commission Engine

A web application that lets energy brokers create and manage commission formulas without touching any code. Admins can build formulas, test them, and see the impact before activating them.

Built with **Laravel** (backend) and **Vue 3** (frontend).

---

## What it does

Energy brokers earn commission based on customer contracts. The commission amount depends on things like how much energy a customer uses, how long their contract is, and how much the contract is worth.

This system lets an admin:
- Write a formula like `(AnnualUsage * 0.05) + (ContractLength * 100)`
- Save it and keep different versions over time
- Calculate the commission for any contract using the active formula
- Test a new formula against all existing contracts **before** switching to it
- See a full history of every calculation that was ever made

---

## Assumptions made during development

- Each formula belongs to one "family" — only one version can be active at a time
- The four supported variables are: AnnualUsage, ContractValue, ContractLength, RiskScore — matching the brief exactly
- Formula validation happens at save time — if the expression cannot be parsed, it is rejected before saving to the database
- Simulation runs against all contracts in the system, not a subset
- The frontend automatically detects the active formula version — no hardcoded IDs

---

## The Math Engine

The main challenge in this assessment was building the formula engine.

Instead of using PHP's `eval()`, I built a simple parser so formulas can be validated safely before they are saved or executed.

The engine works in three stages:

### Tokenizer

The tokenizer reads the formula and breaks it into smaller pieces (tokens) such as variables, numbers, operators and brackets.

Example:

```
(AnnualUsage * 0.05) + (ContractLength * 100)
```

becomes a list of tokens that can be processed by the parser.

### Parser

The parser converts those tokens into a structure that respects mathematical rules.

For example:

* Multiplication and division are evaluated before addition and subtraction
* Expressions inside brackets are evaluated first

This ensures formulas are calculated correctly regardless of how complex they become.

### Evaluator

The evaluator processes the parsed structure and substitutes actual contract values.

Example:

```
AnnualUsage = 50000
ContractLength = 12

50000 × 0.05 = 2500
12 × 100 = 1200
2500 + 1200 = 3700

Final Result = £3700
```

The engine also supports calculated variables which can depend on other calculated variables.

Before evaluation, the dependency resolver determines the correct execution order and prevents circular references such as:

```
A → B → C → A
```

If a circular dependency is detected, the formula is rejected before it can be used.

---

## Tech Stack

- **Backend:** Laravel (PHP)
- **Frontend:** Vue 3 with Composition API
- **Database:** SQLite (zero-config for local development)
- **Tests:** PHPUnit unit tests

---

## Database Tables

| Table | What it stores |
|---|---|
| `formulas` | A named formula, e.g. "Standard Commission Plan" |
| `formula_versions` | Each version of a formula, with its expression |
| `calculated_variables` | Sub-variables that build on each other |
| `contracts` | Customer contracts with usage, value, length, risk |
| `commission_calculations` | Every calculation ever run, with full audit steps |
| `simulation_results` | Results of "what-if" simulations (never real records) |

---

## API Endpoints

| Method | URL | What it does |
|---|---|---|
| GET | `/api/formulas` | List all formulas and versions |
| POST | `/api/formulas` | Create a new formula |
| POST | `/api/formulas/{id}/versions` | Add a new version (validates before saving) |
| POST | `/api/formula-versions/{id}/activate` | Activate a version (deactivates others) |
| GET | `/api/contracts` | List all contracts |
| POST | `/api/contracts/{id}/calculate/{formulaId}` | Run commission calculation |
| GET | `/api/contracts/{id}/calculations` | Audit trail for a contract |
| POST | `/api/formula-versions/{id}/simulate` | Run impact simulation |
| GET | `/api/simulations/{id}` | Check simulation result |

---

## How to run it locally

**Requirements:** PHP 8.4, Composer, Node.js

**1. Clone the repo and install dependencies**
```bash
git clone <your-repo-url>
cd commission-engine
composer install
npm install
```

**2. Set up your environment**
```bash
cp .env.example .env
php artisan key:generate
```

The app uses SQLite by default — no database server needed.

**3. Run migrations and seed sample data**
```bash
php artisan migrate
php artisan db:seed
```

This creates all tables and inserts 4 sample contracts:
- Acme Energy Ltd
- Brightfield Industries
- Northern Power Co
- Solaris Group

**4. Start the servers**

You need two terminals running at the same time:

```bash
# Terminal 1 - Laravel
php artisan serve

# Terminal 2 - Vue/Vite
npm run dev
```

**5. Open the app**

Go to `http://127.0.0.1:8000` in your browser.

---

## Running the tests

```bash
php artisan test tests/Unit
```

## Testing Approach

Most of the testing effort was focused on the custom formula engine, as it contains the core business logic for commission calculations.

The tests cover:

- Formula evaluation
- Operator precedence
- Variable substitution
- Dependency resolution
- Circular dependency detection
- Error handling and invalid expressions

The test suite contains 14 unit tests and runs independently of the database.

Current result:

```text
PASS  Tests\Unit\DependencyResolverTest
PASS  Tests\Unit\EvaluatorTest
PASS  Tests\Unit\ExampleTest

Tests: 14 passed
```

By keeping the formula engine independent from Laravel and the database, the core calculation logic can be tested quickly and in isolation.

---

## Architecture notes

**Why a custom formula engine instead of using `eval()`?**
PHP's `eval()` can execute any code, which is a serious security risk. Instead I built a proper tokenizer, parser, and evaluator — only math expressions are accepted, and everything is validated before saving.

**Why separate the formula engine from the rest of Laravel?**
The engine classes (`Tokenizer`, `Parser`, `Evaluator`, `DependencyResolver`) don't depend on Laravel at all — they're plain PHP classes inside the project. This means they can be tested without a database, called from controllers equally easily, and replaced or extended without touching the rest of the codebase.

**Why does simulation run synchronously?**
The `SimulateFormulaImpact` job class is included in the codebase and designed for async execution. In the current implementation, simulation logic runs directly in the controller for reliability across different environments. In a production system with a managed queue (Redis, SQS), the job would be dispatched asynchronously — the architecture supports this without any structural changes.

**Why does simulation never write to `commission_calculations`?**
That table is the source of truth for real commission records. Simulation is a "what-if" — it only writes a summary to `simulation_results`, so real records are never polluted by test runs.

**Why SQLite?**
SQLite requires zero configuration and works out of the box on any machine. The schema is fully compatible with MySQL — switching is a one-line change in `.env`.