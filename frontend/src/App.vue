<template>
  <div class="container">
    <header>
      <h1>Garage Pro Manager</h1>
      <p class="subtitle">Real-time workshop tracking & customer vehicle management.</p>
    </header>

    <!-- Flash Message -->
    <transition name="fade">
      <div v-if="flash.message" :class="['flash', flash.type]">
        {{ flash.message }}
      </div>
    </transition>

    <div class="top-grid">

      <!-- Register Vehicle -->
      <section class="card">
        <h3>🚗 Register New Vehicle</h3>
        <form @submit.prevent="saveVehicle" style="pointer-events: auto;">
          <div class="field">
            <label>Vehicle Owner</label>
            <select v-model="newVehicle.customer_id" @change="onCustomerChange" style="cursor: pointer; pointer-events: auto;">
              <option value="">-- Select Customer ({{ customers.length }} available) --</option>
              <option value="new">➕ Add New Customer</option>
              <option v-for="c in customers" :key="c.id" :value="c.id">
                {{ c.name }}
              </option>
            </select>
          </div>

          <!-- New Customer Form -->
          <div v-if="newVehicle.customer_id === 'new'" class="new-customer-form">
            <div class="field">
              <label>Customer Name</label>
              <input v-model="newCustomer.name" placeholder="Full name" required />
            </div>
            <div class="field">
              <label>Phone Number</label>
              <input v-model="newCustomer.phone" placeholder="e.g. 123-456-7890" required />
            </div>
            <div class="field">
              <label>Email Address</label>
              <input v-model="newCustomer.email" type="email" placeholder="customer@example.com" required />
            </div>
          </div>

          <div class="field">
            <label>Make / Model</label>
            <input v-model="newVehicle.make" placeholder="e.g. Toyota Hilux" required />
          </div>

          <div class="field">
            <label>License Plate</label>
            <input
              v-model="newVehicle.license_plate"
              placeholder="e.g. KDD 123A"
              required
              style="text-transform: uppercase;"
              @input="newVehicle.license_plate = newVehicle.license_plate.toUpperCase()"
            />
          </div>

          <button type="submit" class="btn btn-green" :disabled="loading">
            {{ loading ? 'Saving...' : newVehicle.customer_id === 'new' ? '+ Add Customer & Vehicle' : '+ Register Vehicle' }}
          </button>
        </form>
      </section>

      <!-- Create Job Card -->
      <section class="card card-blue">
        <h3>📝 Create New Job Card</h3>

        <div class="field">
          <label>Vehicle for Repair</label>
          <select v-model.number="newJob.vehicle_id">
            <option value="">-- Choose a Plate --</option>
            <option v-for="car in vehicles" :key="car.id" :value="car.id">
              {{ car.license_plate }} — {{ car.make }}
            </option>
          </select>
        </div>

        <div class="field">
          <label>Service Description</label>
          <textarea
            v-model="newJob.description"
            placeholder="Describe the fault or service required..."
          ></textarea>
        </div>

        <button class="btn btn-blue" :disabled="loading" @click="createJob">
          {{ loading ? 'Opening...' : '⚡ Open Repair Job' }}
        </button>
      </section>

    </div>

    <!-- Workshop Board -->
    <section class="board">
      <div class="board-header">
        <h3>📋 Live Workshop Board</h3>
        <div class="board-meta">
          <span class="tag pending-tag">{{ pendingCount }} Pending</span>
          <span class="tag done-tag">{{ doneCount }} Done</span>
        </div>
      </div>

      <div v-if="jobs.length === 0" class="empty-state">
        <p>✅ All clear! No active jobs in the workshop.</p>
      </div>

      <div v-else class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Plate</th>
              <th>Make</th>
              <th>Description</th>
              <th>Date</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="job in jobs" :key="job.id">
              <td class="plate">{{ job.license_plate }}</td>
              <td>{{ job.make }}</td>
              <td class="desc">{{ job.description }}</td>
              <td class="date">{{ formatDate(job.created_at) }}</td>
              <td>
                <span :class="['status-badge', job.status]">
                  {{ job.status.toUpperCase() }}
                </span>
              </td>
              <td>
                <button
                  v-if="job.status === 'pending'"
                  class="action-btn"
                  @click="completeJob(job.id)"
                >
                  ✅ Mark Done
                </button>
                <span v-else class="done-text">—</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';

// --- State ---
const customers = ref([]);
const vehicles = ref([]);
const jobs = ref([]);
const loading = ref(false);
const flash = ref({ message: '', type: 'success' });

const newVehicle = ref({ customer_id: '', make: '', model: 'N/A', license_plate: '' });
const newJob = ref({ vehicle_id: '', description: '' });
const newCustomer = ref({ name: '', phone: '', email: '' });

// --- Config ---
const API_BASE = 'http://localhost/garage-system/backend';

// --- Computed ---
const pendingCount = computed(() => jobs.value.filter(j => j.status === 'pending').length);
const doneCount = computed(() => jobs.value.filter(j => j.status === 'done').length);

// --- Flash helper ---
let flashTimer = null;
function showFlash(message, type = 'success') {
  flash.value = { message, type };
  clearTimeout(flashTimer);
  flashTimer = setTimeout(() => (flash.value.message = ''), 3000);
}

// --- API ---
const fetchAllData = async () => {
  try {
    const [cRes, vRes, jRes] = await Promise.all([
      axios.get(`${API_BASE}/get_customers.php`),
      axios.get(`${API_BASE}/get_vehicle.php`),
      axios.get(`${API_BASE}/get_jobs.php`),
    ]);
    customers.value = cRes.data;
    vehicles.value = vRes.data;
    jobs.value = jRes.data;
  } catch (err) {
    showFlash('Failed to load workshop data. Check your connection.', 'error');
    console.error('Fetch error:', err);
  }
};

const saveVehicle = async () => {
  loading.value = true;
  try {
    let customerId = newVehicle.value.customer_id;

    // Validate customer selection
    if (!customerId) {
      showFlash('Please select a customer or add a new one.', 'error');
      return;
    }

    // If adding new customer, create them first
    if (customerId === 'new') {
      if (!newCustomer.value.name.trim() || !newCustomer.value.phone.trim() || !newCustomer.value.email.trim()) {
        showFlash('Please fill in all customer details.', 'error');
        return;
      }

      const customerRes = await axios.post(`${API_BASE}/add_customer.php`, newCustomer.value);
      if (customerRes.data.status === 'success') {
        customerId = customerRes.data.customer_id;
        showFlash('Customer added successfully!');
      } else {
        showFlash(customerRes.data.message || 'Error adding customer.', 'error');
        return;
      }
    }

    // Validate vehicle details
    if (!newVehicle.value.make.trim() || !newVehicle.value.license_plate.trim()) {
      showFlash('Please fill in vehicle make and license plate.', 'error');
      return;
    }

    // Now register the vehicle with the customer ID
    const vehicleData = {
      customer_id: customerId,
      make: newVehicle.value.make.trim(),
      model: 'N/A',
      license_plate: newVehicle.value.license_plate.trim().toUpperCase()
    };

    const res = await axios.post(`${API_BASE}/add_vehicle.php`, vehicleData);
    showFlash(res.data.message || 'Vehicle registered successfully.');

    // Reset forms
    newVehicle.value = { customer_id: '', make: '', model: 'N/A', license_plate: '' };
    newCustomer.value = { name: '', phone: '', email: '' };
    showNewCustomerForm.value = false;

    await fetchAllData();
  } catch (err) {
    showFlash(err.response?.data?.message || 'Error registering vehicle.', 'error');
  } finally {
    loading.value = false;
  }
};

const createJob = async () => {
  if (!newJob.value.vehicle_id || !newJob.value.description.trim()) {
    showFlash('Please select a vehicle and describe the job.', 'error');
    return;
  }
  loading.value = true;
  try {
    const res = await axios.post(`${API_BASE}/add_job.php`, newJob.value);
    showFlash(res.data.message || 'Job card opened.');
    newJob.value = { vehicle_id: '', description: '' };
    await fetchAllData();
  } catch (err) {
    showFlash(err.response?.data?.message || 'Error opening job card.', 'error');
  } finally {
    loading.value = false;
  }
};

const completeJob = async (id) => {
  if (!confirm('Mark this repair as finished?')) return;
  try {
    await axios.post(`${API_BASE}/complete_job.php`, { job_id: id });
    showFlash('Job marked as complete.');
    await fetchAllData();
  } catch (err) {
    showFlash('Failed to update job status.', 'error');
  }
};

// --- Helpers ---
const formatDate = (dateStr) => {
  if (!dateStr) return '—';
  return new Date(dateStr).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: '2-digit' });
};

const onCustomerChange = () => {
  // Reset new customer form when switching away from "new"
  if (newVehicle.value.customer_id !== 'new') {
    newCustomer.value = { name: '', phone: '', email: '' };
  }
};

onMounted(fetchAllData);
</script>

<style scoped>
* { box-sizing: border-box; }

.container {
  max-width: 1100px;
  margin: auto;
  font-style: oblique;
  font-display: swap;
  padding: 24px 20px;
  color: #333;
  font-family: 'Trebuchet MS', 'Lucida Sans Unicode', 'Lucida Grande', 'Lucida Sans', Arial, sans-serif;
}

header {
  text-align: center;
  margin-bottom: 32px;
}

h1 {
  font-size: 2.2rem;
  color: #2c3e50;
  margin-bottom: 6px;
}

.subtitle {
  color: #7f8c8d;
  font-size: 0.95rem;
}

/* Flash */
.flash {
  padding: 14px 18px;
  border-radius: 9px;
  font-size: 0.9rem;
  margin-bottom: 22px;
  font-weight: 500;
  border-left: 4px solid;
  animation: slideIn 0.3s ease-out;
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.flash.success { 
  background: #eafaf1; 
  color: #1e8449; 
  border-color: #27ae60;
}
.flash.error { 
  background: #fdedec; 
  color: #c0392b; 
  border-color: #e74c3c;
}
.fade-enter-active, .fade-leave-active { transition: opacity 0.3s ease, transform 0.3s ease; }
.fade-enter-from { opacity: 0; transform: translateY(-10px); }
.fade-leave-to { opacity: 0; }

/* Layout */
.top-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 24px;
  margin-bottom: 36px;
}

.card {
  background: #fff;
  padding: 26px;
  border-radius: 12px;
  border: 1px solid #e8e8e8;
  box-shadow: 0 2px 8px rgba(0,0,0,0.06);
  transition: all 0.3s ease;
  position: relative;
  z-index: 1;
  overflow: visible;
}

.card:hover {
  box-shadow: 0 4px 16px rgba(0,0,0,0.08);
  border-color: #ddd;
  background-color: #ebeced;
}

.card-blue {
  background: linear-gradient(135deg, #f0f5fb 0%, #f8fbff 100%);
  border-color: #c8ddf0;
}

.card h3 {
  margin: 0 0 20px;
  font-size: 1.05rem;
  color: #2c3e50;
  font-weight: 700;
}

/* Form */
.field {
  margin-bottom: 16px;
}

.field:last-child {
  margin-bottom: 10px;
}

label {
  display: block;
  font-size: 0.8rem;
  color: #555;
  margin-bottom: 6px;
  font-weight: 600;
  letter-spacing: 0.02em;
}

input, select, textarea {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid #ddd;
  border-radius: 8px;
  font-size: 0.9rem;
  font-family: inherit;
  color: #333;
  background: #fff;
  transition: all 0.2s ease;
  position: relative;
  z-index: 1;
}

select {
  -webkit-appearance: menulist;
  -moz-appearance: menulist;
  appearance: auto;
  background-image: none;
  background-color: #fff;
  position: relative;
  z-index: 10;
  overflow: visible;
}

input:focus, select:focus, textarea:focus {
  outline: none;
  border-color: #3498db;
  box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
  background: #fafbff;
}

input::placeholder, textarea::placeholder {
  color: #bbb;
}

textarea {
  height: 85px;
  resize: vertical;
  font-family: 'Segoe UI', sans-serif;
}

.btn {
  width: 100%;
  padding: 12px 16px;
  border: none;
  border-radius: 8px;
  font-size: 0.9rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.25s ease;
  margin-top: 6px;
  text-transform: none;
  letter-spacing: 0.02em;
}

.btn:hover:not(:disabled) { 
  opacity: 0.92; 
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(0,0,0,0.12);
}
.btn:active:not(:disabled) { transform: translateY(0) scale(0.98); }
.btn:disabled { opacity: 0.5; cursor: not-allowed; }

.btn-green { background: #42b883; color: #fff; }
.btn-blue  { background: #3498db; color: #fff; }

/* New Customer Form */
.new-customer-form {
  background: #aeb2c7;
  border: 1px solid #0c24d4;
  border-radius: 8px;
  padding: 16px;
  margin: 12px 0;
  animation: slideDown 0.3s ease-out;
}

@keyframes slideDown {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* Board */
.board-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  border-bottom: 2px solid #2c3e50;
  padding-bottom: 10px;
  margin-bottom: 16px;
}

.board-header h3 {
  margin: 0;
  font-size: 1rem;
  color: #2c3e50;
}

.board-meta {
  display: flex;
  gap: 8px;
}

.tag {
  font-size: 0.75rem;
  padding: 3px 10px;
  border-radius: 20px;
  font-weight: 600;
}

.pending-tag { background: #fff5eb; color: #d35400; border: 1px solid #ffe0b2; }
.done-tag    { background: #ebfaf0; color: #27ae60; border: 1px solid #c8e6c9; }

/* Empty state */
.empty-state {
  text-align: center;
  padding: 60px 20px;
  color: #aaa;
  background: linear-gradient(135deg, #fafbfc 0%, #f5f7f9 100%);
  border-radius: 12px;
  border: 2px dashed #ddd;
  font-size: 1rem;
  font-weight: 500;
}

/* Table */
.table-wrap {
  overflow-x: auto;
  border-radius: 12px;
  box-shadow: 0 4px 15px rgba(0,0,0,0.08);
  background: white;
}

table {
  width: 100%;
  border-collapse: separate;
  border-spacing: 0;
  background: #fff;
}

thead {
  background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
  color: #fff;
}

th {
  padding: 15px 16px;
  text-align: left;
  font-size: 0.8rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

td {
  padding: 14px 16px;
  border-bottom: 1px solid #f0f0f0;
  font-size: 0.88rem;
  vertical-align: middle;
}

tbody tr {
  transition: all 0.2s ease;
}

tbody tr:hover {
  background: #f8fbff;
}

tbody tr:hover td {
  background: #f8fbff;
}

tr:last-child td { border-bottom: none; }

.plate {
  font-weight: 700;
  color: #2c3e50;
  white-space: nowrap;
}

.desc {
  color: #555;
  max-width: 220px;
}

.date {
  color: #999;
  font-size: 0.8rem;
  white-space: nowrap;
}

/* Status badges */
.status-badge {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 3px 10px;
  border-radius: 20px;
  letter-spacing: 0.04em;
  white-space: nowrap;
}

.status-badge.pending { background: #fff5eb; color: #d35400; border: 1px solid #ffe0b2; }
.status-badge.done    { background: #ebfaf0; color: #27ae60; border: 1px solid #c8e6c9; }

/* Action */
.action-btn {
  background: linear-gradient(135deg, #e8f5e9 0%, #f1f8f6 100%);
  border: 1px solid #a5d6a7;
  padding: 6px 14px;
  border-radius: 6px;
  cursor: pointer;
  font-size: 0.78rem;
  font-weight: 600;
  transition: all 0.2s ease;
  white-space: nowrap;
  color: #27ae60;
}

.action-btn:hover { 
  background: linear-gradient(135deg, #d4edda 0%, #c8e6c9 100%);
  border-color: #81c784;
  box-shadow: 0 2px 6px rgba(39, 174, 96, 0.2);
  transform: translateY(-1px);
}

.action-btn:active {
  transform: translateY(0);
  box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
}

.done-text { color: #ddd; }

@keyframes slideDown {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@media (max-width: 900px) {
  .top-grid {
    grid-template-columns: 1fr;
  }

  .board-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 10px;
  }

  .board-meta {
    flex-wrap: wrap;
  }

  .table-wrap {
    margin: 0 -20px;
    padding: 0 20px;
  }
}

@media (max-width: 680px) {
  .container {
    padding: 16px 14px;
  }

  h1 {
    font-size: 1.8rem;
    
  }

  

  .card {
    padding: 20px;
  }

  .card h3 {
    font-size: 0.98rem;
    border-radius: 70%;
  }

  .field {
    margin-bottom: 14px;
  }

  th,
  td {
    padding: 12px 10px;
    font-size: 0.82rem;
  }

  .status-badge {
    padding: 4px 8px;
    font-size: 0.72rem;
    background-color: #555;
    border-radius: 70px;
  }

  .action-btn {
    padding: 8px 10px;
    font-size: 0.76rem;
    border-radius: 70%;
  }

  .board-header {
    border-bottom: none;
    padding-bottom: 0;
  }

  .table-wrap {
    box-shadow: none;
  }

  .desc {
    max-width: none;
  }
}
</style>