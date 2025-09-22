<template>
  <v-container class="fill-height" max-width="900">
    <div>
      <v-row>
        <v-col cols="12">
          <v-card
            class="py-4"
            color="surface-variant"
            image="https://cdn.vuetifyjs.com/docs/images/one/create/feature.png"
            rounded="lg"
            variant="tonal"
          >
            <template #title>
              <label for="stationSelect" class="text-h5 font-weight-bold">
                Choose a Station:
              </label>
                <select id="stationSelect" v-model="selectedOption">
                  <option v-for="option in options" :key="option.Code" :value="option.Code">
                    {{ option.Name }}
                  </option>
                </select>
            </template>
          </v-card>
        </v-col>
      </v-row>
    </div>
  </v-container>
</template>

<script lang="ts">
  import axios from 'axios';
  import { ref } from 'vue';

  const StationsList = ref('loading...');

  export default {
    name: "StationsSelectComponent",
    props: {
      options: {
        type: Array,
        required: true,
      },
    },
    data() {
      return {
        selectedOption: null,
      };
    },
    emits: ['data-loaded'],
    async mounted() {
        try {
            const response = await axios.get('http://localhost:8000/stations');
            this.StationsList = response.data;
            console.log('Stations loaded:', this.StationsList);

        } catch (error) {
            console.error('Error loading stations:', error);
        }
        //this.$emit('data-loaded', this.StationsList);}
    },
  };
</script>