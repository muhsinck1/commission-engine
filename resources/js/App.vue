<template>
  <!-- main app shell with tabs -->
  <div class="app">
    <header class="header">
      <h1>Commission Engine</h1>
      <p>Dynamic formula builder for energy broker commissions</p>
    </header>

    <nav class="tabs">
      <button :class="{ active: tab === 'formulas' }" @click="tab = 'formulas'">Formulas</button>
      <button :class="{ active: tab === 'calculator' }" @click="tab = 'calculator'">Calculator</button>
      <button :class="{ active: tab === 'simulation' }" @click="tab = 'simulation'">Simulation</button>
      <button :class="{ active: tab === 'audit' }" @click="tab = 'audit'">Audit Trail</button>
    </nav>

    <main class="content">

      <!-- formula builder section -->
      <div v-if="tab === 'formulas'">
        <h2>Create a New Formula</h2>
        <div class="form-row">
          <input v-model="newFormula.name" placeholder="Formula name, e.g. Standard Commission" />
          <input v-model="newFormula.description" placeholder="Description (optional)" />
          <button @click="createFormula">+ Create Formula</button>
        </div>

        <h2 style="margin-top: 32px;">Existing Formulas</h2>
        <div v-for="formula in formulas" :key="formula.id" class="formula-card">
          <h3>{{ formula.name }}</h3>
          <p>{{ formula.description }}</p>

          <div class="add-version">
            <input v-model="newVersionExpression[formula.id]" placeholder="e.g. (AnnualUsage * 0.05) + (ContractLength * 100)" />
            <button @click="addVersion(formula.id)">+ Add Version</button>
          </div>

          <table class="version-table">
            <thead>
              <tr><th>Version</th><th>Expression</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
              <tr v-for="version in formula.versions" :key="version.id">
                <td>v{{ version.version_number }}</td>
                <td><code>{{ version.expression }}</code></td>
                <td>
                  <span :class="version.is_active ? 'badge active' : 'badge'">
                    {{ version.is_active ? 'Active' : 'Inactive' }}
                  </span>
                </td>
                <td>
                  <button v-if="!version.is_active" @click="activateVersion(version.id)">Activate</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- contract calculator section -->
      <div v-if="tab === 'calculator'">
        <h2>Calculate Commission</h2>

        <div v-for="contract in contracts" :key="contract.id" class="contract-card">
          <div class="contract-info">
            <strong>{{ contract.customer_name }}</strong>
            <span>Usage: {{ contract.annual_usage }} | Value: {{ contract.contract_value }} | Length: {{ contract.contract_length }}mo</span>
          </div>
          <button @click="calculateCommission(contract.id)">Calculate</button>
        </div>

        <div v-if="calculationResult" class="result-box">
          <h3>Result: £{{ calculationResult.result }}</h3>
          <p class="steps-label">Calculation steps:</p>
          <ol>
            <li v-for="(step, i) in calculationResult.calculation_steps" :key="i">
              {{ step.operation }} = {{ step.result }}
            </li>
          </ol>
        </div>
      </div>

      <!-- simulation section -->
      <div v-if="tab === 'simulation'">
        <h2>Simulate Formula Impact</h2>
        <p class="hint">Pick a draft version to see its impact before activating it.</p>

        <div v-for="formula in formulas" :key="formula.id">
          <div v-for="version in formula.versions.filter(v => !v.is_active)" :key="version.id" class="sim-card">
            <div>
              <strong>{{ formula.name }} — v{{ version.version_number }}</strong>
              <p><code>{{ version.expression }}</code></p>
            </div>
            <button @click="runSimulation(version.id)">Run Simulation</button>
          </div>
        </div>

        <div v-if="simulationPending" class="hint">Running simulation...</div>

        <div v-if="simulationResult" class="result-box">
          <h3>Simulation Result</h3>
          <table class="sim-table"><tbody>
            <tr><td>Affected contracts</td><td>{{ simulationResult.affected_contracts }}</td></tr>
            <tr><td>Current total commission</td><td>£{{ simulationResult.old_total }}</td></tr>
            <tr><td>New total commission</td><td>£{{ simulationResult.new_total }}</td></tr>
            <tr>
              <td>Difference</td>
              <td :class="simulationResult.difference > 0 ? 'positive' : 'negative'">
                {{ simulationResult.difference > 0 ? '+' : '' }}£{{ simulationResult.difference }}
              </td>
            </tr>
          </tbody></table>
        </div>
      </div>

      <!-- audit trail section -->
      <div v-if="tab === 'audit'">
        <h2>Audit Trail</h2>
        <p class="hint">Every commission calculation, with full step-by-step breakdown.</p>

        <div v-for="calc in auditTrail" :key="calc.id" class="audit-card">
          <div class="audit-header">
            <strong>Contract #{{ calc.contract_id }}</strong>
            <span>Formula v{{ calc.formula_version?.version_number }}</span>
            <span>£{{ calc.result }}</span>
            <span class="audit-date">{{ new Date(calc.calculated_at).toLocaleString() }}</span>
          </div>
          <ol class="audit-steps">
            <li v-for="(step, i) in calc.calculation_steps" :key="i">
              {{ step.operation }} = {{ step.result }}
            </li>
          </ol>
        </div>
      </div>

    </main>
  </div>
</template>

<script setup>
// which tab is showing right now
import { ref, onMounted, reactive, watch } from 'vue'

const tab = ref('formulas')
const formulas = ref([])
const newFormula = ref({ name: '', description: '' })
const newVersionExpression = reactive({})
const contracts = ref([])
const calculationResult = ref(null)
const simulationResult = ref(null)
const simulationPending = ref(false)
const auditTrail = ref([])

onMounted(() => {
  loadFormulas()
  loadContracts()
})

// load audit trail when switching to that tab
watch(tab, (newTab) => {
  if (newTab === 'audit') loadAuditTrail()
})

async function loadFormulas() {
  const res = await fetch('/api/formulas')
  formulas.value = await res.json()
}

async function createFormula() {
  await fetch('/api/formulas', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(newFormula.value),
  })
  newFormula.value = { name: '', description: '' }
  await loadFormulas()
}

async function addVersion(formulaId) {
  const expression = newVersionExpression[formulaId]
  if (!expression) return

  const res = await fetch(`/api/formulas/${formulaId}/versions`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ expression }),
  })

  if (!res.ok) {
    const error = await res.json()
    alert('Invalid formula: ' + (error.message || 'check your expression'))
    return
  }

  newVersionExpression[formulaId] = ''
  await loadFormulas()
}

async function activateVersion(versionId) {
  await fetch(`/api/formula-versions/${versionId}/activate`, { method: 'POST' })
  await loadFormulas()
}

async function loadContracts() {
  const res = await fetch('/api/contracts')
  contracts.value = await res.json()
}

async function calculateCommission(contractId) {
  const res = await fetch(`/api/contracts/${contractId}/calculate/1`, { method: 'POST' })
  calculationResult.value = await res.json()
}

async function runSimulation(versionId) {
  simulationResult.value = null
  simulationPending.value = true

  const res = await fetch(`/api/formula-versions/${versionId}/simulate`, { method: 'POST' })
  const { id } = await res.json()

  // poll every second until the queue job marks it completed
  const poll = setInterval(async () => {
    const checkRes = await fetch(`/api/simulations/${id}`)
    const data = await checkRes.json()

    if (data.status === 'completed') {
      clearInterval(poll)
      simulationPending.value = false
      simulationResult.value = data
    }
  }, 1000)
}

async function loadAuditTrail() {
  const res = await fetch('/api/contracts/1/calculations')
  auditTrail.value = await res.json()
}
</script>

<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Segoe UI', sans-serif; background: #f5f7fa; }
.header { background: #1a1a2e; color: white; padding: 24px 32px; }
.header h1 { font-size: 24px; }
.header p { color: #aaa; margin-top: 4px; font-size: 14px; }
.tabs { display: flex; gap: 4px; background: white; padding: 0 32px; border-bottom: 1px solid #e0e0e0; }
.tabs button { padding: 14px 20px; border: none; background: none; cursor: pointer; font-size: 14px; color: #666; border-bottom: 3px solid transparent; }
.tabs button.active { color: #2563eb; border-bottom-color: #2563eb; font-weight: 600; }
.content { padding: 32px; max-width: 900px; }
h2 { font-size: 18px; color: #1a1a2e; margin-bottom: 12px; }
.hint { font-size: 13px; color: #888; margin-bottom: 16px; }
.form-row { display: flex; gap: 8px; margin-bottom: 8px; }
.form-row input { flex: 1; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; }
.form-row button { padding: 10px 18px; background: #2563eb; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; }
{ background: white; padding: 20px; border-radius: 10px; margin-bottom: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
.formula-card h3 { font-size: 16px; margin-bottom: 4px; }
.formula-card p { color: #666; font-size: 13px; margin-bottom: 12px; }
.add-version { display: flex; gap: 8px; margin-bottom: 12px; }
.add-version input { flex: 1; padding: 8px 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 13px; }
.add-version button { padding: 8px 14px; background: #16a34a; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 13px; }
.version-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.version-table th { text-align: left; padding: 8px; border-bottom: 1px solid #eee; color: #999; font-weight: 500; }
.version-table td { padding: 8px; border-bottom: 1px solid #f5f5f5; }
.badge { background: #f0f0f0; color: #666; padding: 2px 8px; border-radius: 10px; font-size: 12px; }
.badge.active { background: #dcfce7; color: #16a34a; }
.version-table button { padding: 4px 10px; background: #2563eb; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; }
.contract-card { background: white; padding: 16px 20px; border-radius: 10px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
.contract-info { display: flex; flex-direction: column; gap: 4px; }
.contract-info span { font-size: 12px; color: #888; }
.contract-card button { padding: 8px 16px; background: #2563eb; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 13px; }
.result-box { background: white; padding: 20px; border-radius: 10px; margin-top: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
.result-box h3 { color: #16a34a; font-size: 22px; margin-bottom: 12px; }
.steps-label { font-size: 13px; color: #888; margin-bottom: 6px; }
.result-box ol { padding-left: 20px; font-size: 14px; color: #333; }
.result-box li { margin-bottom: 4px; }
.sim-card { background: white; padding: 16px 20px; border-radius: 10px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
.sim-card p { font-size: 12px; color: #888; margin-top: 4px; }
.sim-card button { padding: 8px 16px; background: #7c3aed; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 13px; white-space: nowrap; }
.sim-table { width: 100%; font-size: 14px; border-collapse: collapse; }
.sim-table td { padding: 8px 4px; border-bottom: 1px solid #f0f0f0; }
.sim-table td:last-child { font-weight: 600; text-align: right; }
.positive { color: #dc2626; }
.negative { color: #16a34a; }
.audit-card { background: white; padding: 16px 20px; border-radius: 10px; margin-bottom: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
.audit-header { display: flex; gap: 20px; align-items: center; margin-bottom: 10px; font-size: 14px; }
.audit-date { color: #888; font-size: 12px; margin-left: auto; }
.audit-steps { padding-left: 20px; font-size: 13px; color: #555; }
.audit-steps li { margin-bottom: 3px; }
</style>