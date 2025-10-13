<template>
  <v-container class="fill-height" max-width="900">
    <div>
      <v-row>
        <v-col cols="12">
          <v-card
            class="py-4"
            color="surface-variant"
            rounded="lg"
            variant="tonal"
          >
            <template #title>
                <div class="d-flex align-center justify-space-between px-3">
                    <div class="station-select-container flex-grow-1">
                        <label for="stationSelect" class="text-h5 font-weight-bold">
                            Choose a Station:
                        </label>
                        <select 
                          id="stationSelect" 
                          v-model="selectedOption" 
                          @change="fetchStationData" 
                          class="form-select"
                          aria-describedby="station-select-help"
                        >
                          <option disabled value="" aria-label="Select a station">
                              Select an option
                          </option>
                          <option 
                            v-for="option in sortedStationsList" 
                            :key="option.value" 
                            :value="option.value"
                            :aria-label="option.text"
                          >
                              {{ option.text }}
                          </option>
                        </select>
                        <div id="station-select-help" class="visually-hidden">
                          Select a station to view upcoming train arrivals
                        </div>
                    </div>
                    <div class="refresh-button-container ms-4">
                        <v-btn
                          v-if="selectedOption"
                          :loading="isLoading"
                          :disabled="isLoading"
                          icon="mdi-refresh"
                          color="primary"
                          variant="outlined"
                          class="refresh-btn"
                          @click="refreshData"
                          aria-label="Refresh train arrivals"
                        >
                          <span class="visually-hidden">Refresh train arrivals</span>
                          <v-tooltip activator="parent" location="top">
                              Refresh train arrivals
                          </v-tooltip>
                        </v-btn>
                    </div>
                </div>
            </template>

            <!-- Status Messages -->
            <div 
              v-if="stationError" 
              class="error-message" 
              role="alert"
              aria-live="assertive"
            >
              <span aria-hidden="true">⚠️</span> Ooops, looks like we're having trouble getting train times. Please try again.
            </div>

            <div 
              v-else-if="Array.isArray(stationData) && (stationData.length === 0 || filteredStationData.length === 0)" 
              class="info-message pa-4"
              role="status"
              aria-live="polite"
            >
              <p>No data available for this station. Please select another station to see upcoming trains.</p>
              <p>{{ stationData }}</p>
              <p>{{ filteredStationData }}</p>
            </div>

            <!-- Train Arrivals Data -->
            <div v-else-if="stationData" aria-live="assertive">
                <h2 class="mx-3 mt-6 text-h5">
                  Upcoming Trains for {{ selectedStation ? selectedStation.text : selectedOption }}
                </h2>
                <table 
                  v-if="Array.isArray(stationData) && stationData.length > 0" 
                  class="table table-striped"
                  role="grid"
                  aria-label="Train arrivals"
                >
                  <thead>
                    <tr>
                      <th scope="col" role="columnheader">Destination (Line)</th>
                      <th scope="col" role="columnheader">Arrival Time</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr 
                      v-for="item in filteredStationData" 
                      :key="item.id"
                      role="row"
                    >
                      <td role="gridcell">{{ item.DestinationName }} ({{ lineNames[item.Line] || item.Line }} Line)</td>
                      <td role="gridcell">{{ formatArrivalTime(item.Min) }}</td>
                    </tr>
                  </tbody>
                </table>
            </div>

            <div 
              v-else 
              class="info-message pa-4"
              role="status"
              aria-live="polite"
            >
              <p>Please select a station to see upcoming trains.</p>
            </div>

            <!-- Loading State -->
            <div 
              v-if="isLoading" 
              class="pa-4 text-center"
              role="status"
              aria-live="polite"
            >
              <v-progress-circular 
                indeterminate 
                color="primary"
                aria-label="Loading train arrivals"
              ></v-progress-circular>
              <span class="visually-hidden">Loading train arrivals</span>
            </div>
          </v-card>
        </v-col>
      </v-row>
    </div>
  </v-container>
</template>

<script lang="ts">
import axios from 'axios';
import { defineComponent } from 'vue';
import { backendUrl } from '@/constants';

interface StationOption {
  value: string | number;
  text: string;
}

// Add lineNames mapping for WMATA lines
const lineNames: Record<string, string> = {
  "RD": "Red",
  "BL": "Blue",
  "YL": "Yellow",
  "OR": "Orange",
  "GR": "Green",
  "SV": "Silver"
};

export default defineComponent({
  name: "StationsSelectComponent",
  data() {
    return {
      stationsList: [] as StationOption[],  // Keep this
      selectedOption: "",
      stationData: [] as Array<any> | { error: string } | null,
      lineNames,
      isLoading: false
    };
  },
  async mounted() {
      try {
          const response = await axios.get(`${backendUrl}/api/stations`);
          this.stationsList = response.data;
      } catch (error) {
          console.error('Error loading stations:', error);
      }
  },
  computed: {
      sortedStationsList(): StationOption[] {
          return Array.isArray(this.stationsList)
          ? [...this.stationsList].sort((a, b) => a.text.localeCompare(b.text))
          : [];
      },
      selectedStation() {
          return this.sortedStationsList.find(
            option => option.value === this.selectedOption
          );
      },
      stationError() {
          return this.stationData && !Array.isArray(this.stationData) && this.stationData.error ? this.stationData.error : "";
      },
      filteredStationData() {
          return Array.isArray(this.stationData)
          ? this.stationData.filter(item => item.DestinationName !== 'No Passenger')
          : [];
      },
  },
  methods: {
      formatArrivalTime(min: string) {
          if (!min || min === "---") return "no info";
          if (min === "BRD") return "Boarding";
          if (min === "ARR") return "Arriving";
          return /^\d+$/.test(min) ? `${min} minutes` : min;
      },
      async fetchStationData() {
          if (!this.selectedOption) {
              this.stationData = [];
              console.warn('No station selected.');
              return;
          }
          this.isLoading = true;
          console.log(`Fetching data for station: ${this.selectedOption}`);
          try {
              const response = await axios.get(`${backendUrl}/api/arrivals/${this.selectedOption}`);
              // Ensure stationData is always an array or an object with error
                console.log('Fetched station data:', response.data);
              if (Array.isArray(response.data)) {
                  this.stationData = response.data;
                  console.log('Station data set to:', this.stationData);
              } else if (response.data && response.data.error) {
                  this.stationData = [];
                  console.error('API Error:', response.data.error);
              } else {
                  this.stationData = [];
                  console.error('Unexpected API response format:', response.data);
              }
          } catch (error) {
              console.error('Error fetching station data:', error);
              this.stationData = [];
          } finally {
              this.isLoading = false;
              console.log('Loading complete. isLoading set to false.');
          }
      },
      refreshData() {
          this.fetchStationData();
      },
  }
});
</script>

<style scoped>
.station-select-container {
  flex: 1;
  min-width: 0;
}

.form-select {
  width: 100%;
  max-width: 500px;
  padding: 8px;
  border-radius: 4px;
  border: 1px solid rgba(255, 255, 255, 0.3);
  background-color: rgba(0, 0, 0, 0.1);
  color: rgba(255, 255, 255, 0.9);
}

.form-select:focus {
  outline: 2px solid var(--v-primary-base);
  outline-offset: 2px;
}

.refresh-button-container {
  display: flex;
  align-items: flex-end;
  padding-bottom: 8px;
}

.refresh-btn {
  border-color: rgba(255, 255, 255, 0.3) !important;
  color: rgba(255, 255, 255, 0.9) !important;
}

.refresh-btn:hover {
  border-color: rgba(255, 255, 255, 0.6) !important;
  opacity: 0.9;
}

.refresh-btn:focus {
  outline: 2px solid var(--v-primary-base);
  outline-offset: 2px;
}

/* Utility class for screen reader only content */
.visually-hidden {
  position: absolute !important;
  width: 1px !important;
  height: 1px !important;
  padding: 0 !important;
  margin: -1px !important;
  overflow: hidden !important;
  clip: rect(0,0,0,0) !important;
  white-space: nowrap !important;
  border: 0 !important;
}

/* High contrast table styles */
.table {
  width: 100%;
  border-collapse: collapse;
  margin: 1rem 0;
  color: rgba(255, 255, 255, 0.9);
}

.table th,
.table td {
  padding: 0.75rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.2);
}

.table th {
  text-align: left;
  font-weight: bold;
}

.table tr:hover {
  background-color: rgba(255, 255, 255, 0.1);
}

/* Status message styles */
.error-message,
.info-message {
  padding: 1rem;
  margin: 1rem;
  border-radius: 4px;
}

.error-message {
  background-color: rgba(255, 0, 0, 0.15);
  color: #ff8080;
  border: 1px solid rgba(255, 0, 0, 0.3);
}

.info-message {
  background-color: rgba(255, 255, 255, 0.1);
  color: rgba(255, 255, 255, 0.9);
  border: 1px solid rgba(255, 255, 255, 0.2);
}
</style>