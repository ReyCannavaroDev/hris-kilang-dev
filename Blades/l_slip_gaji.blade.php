@verbatim
<div class="flex flex-col gap-y-3">
  <div class="flex gap-x-4 px-2">
    <div class="flex flex-col border rounded shadow-sm px-6 py-6 <md:w-full w-full bg-white">
      <div class="mb-4">
        <h1 class="text-[24px] mb-4 font-bold">
          Laporan Slip Gaji
        </h1>
        <hr>
      </div>
      <div class="grid <md:grid-cols-1 grid-cols-2 gap-x-[60px] gap-y-[12px] px-4">
        <!-- START COLUMN -->
        <div>
          <label class="font-semibold">Tipe Export</label>
          <FieldSelect :bind="{ readonly: !actionText }" class="w-full py-2 !mt-0" :value="values.tipe"
            :errorText="formErrors.tipe ? 'failed' : ''" @input="v => values.tipe = v" :hints="formErrors.tipe"
            :check="false" label="" :options="['Excel','PDF','HTML']" placeholder="Pilih Tipe Export" valueField="key"
            displayField="key" />
        </div>
        <div>
          <label class="font-semibold">Pilih Final Gaji</label>
          <FieldPopup :value="values.f_id" :errorText="formErrors.f_id ? 'failed' : ''" @input="v => {
            values.f_id = v;
            clearKaryPopup();
            karyPopup.items = [];
          }"
            :hints="formErrors.f_id" class="w-full py-2 !mt-0" valueField="id" displayField="nomor" placeholder=""
            label="" :check="false" :api="{
      url: `${store.server.url_backend}/operation/t_final_gaji`,
      headers: {
        'Content-Type': 'Application/json',
        Authorization: `${store.user.token_type} ${store.user.token}`
      },
      params: {
        simplest: true,
        searchfield: 'this.desc, this.nomor, this.periode_awal, this.periode_akhir'
      }
    }" :columns="[
      {
        headerName: 'No',
        valueGetter: (p) => p.node.rowIndex + 1,
        width: 60,
        sortable: false,
        resizable: false,
        filter: false,
        cellClass: ['justify-center', 'bg-gray-50']
      },
      {
        flex: 1,
        field: 'nomor',
        wrapText: true,
        sortable: false,
        resizable: true,
        filter: 'ColFilter',
        cellClass: ['border-r', '!border-gray-200', 'justify-end']
      },
      {
        flex: 1,
        field: 'desc',
        wrapText: true,
        headerName: 'Nama Karyawan',
        sortable: false,
        resizable: true,
        filter: 'ColFilter',
        cellClass: ['border-r', '!border-gray-200', 'justify-start']
      },
      {
        flex: 1,
        field: 'periode_awal',
        wrapText: true,
        headerName: 'Periode Awal',
        sortable: false,
        resizable: true,
        filter: 'ColFilter',
        cellClass: ['border-r', '!border-gray-200', 'justify-start']
      },
      {
        flex: 1,
        field: 'periode_akhir',
        wrapText: true,
        headerName: 'Periode Akhir',
        sortable: false,
        resizable: true,
        filter: 'ColFilter',
        cellClass: ['border-r', '!border-gray-200', 'justify-start']
      }
    ]" />
        </div>

        <div>
          <label class="font-semibold">Nama Karyawan</label>
          <div class="relative w-full py-2 !mt-0">
            <input
              type="text"
              readonly
              :value="karyPopup.selectedLabel"
              @click="openKaryPopup"
              :placeholder="values.f_id ? 'Cari Karyawan' : 'Harap pilih Final Gaji terlebih dahulu'"
              :class="[
                'w-full border rounded px-3 py-2 pr-14 text-sm focus:outline-none cursor-pointer',
                !values.f_id ? 'bg-gray-100 text-gray-400' : 'bg-white text-gray-800 hover:border-blue-400',
                formErrors.f_det_id ? 'border-red-500' : 'border-gray-300'
              ]"
            />
            <div class="absolute inset-y-0 right-2 flex items-center gap-2">
              <button
                v-if="karyPopup.selectedLabel"
                type="button"
                @click.stop="clearKaryPopup"
                class="text-gray-400 hover:text-red-500 p-1"
                title="Hapus pilihan"
              >
                <Icon fa="times" />
              </button>
              <button
                type="button"
                @click="openKaryPopup"
                class="text-gray-500 hover:text-blue-600 p-1"
                title="Cari Karyawan"
              >
                <Icon fa="search" />
              </button>
            </div>
          </div>
          <p v-if="formErrors.f_det_id" class="text-xs text-red-500 mt-1">{{ formErrors.f_det_id }}</p>
        </div>
      </div>
      <!-- END COLUMN -->
      <div class="flex flex-row justify-end space-x-[20px] mt-[1em]">
        <button @click="onGenerate" class="bg-green-600 hover:bg-green-800 duration-300 text-white px-[36.5px] py-[12px] rounded-[6px] ">
            {{ values.tipe?.toLowerCase() === 'html' ? 'View' : 'Export' }}
          </button>
      </div>
      <!-- ACTION BUTTON START -->
      <div class="overflow-x-auto mt-6 mb-4 px-4" v-show="exportHtml">
        <hr>
        <div id="exportTable">
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal Popup Autoload Karyawan -->
<div v-show="karyPopup.open" class="fixed inset-0 flex items-center justify-center z-50">
  <div class="fixed inset-0 bg-black opacity-50" @click="closeKaryPopup"></div>
  <div class="bg-white w-11/12 md:w-4/5 lg:w-3/4 max-w-5xl mx-auto rounded-lg shadow-xl z-50 overflow-hidden">
    <div class="p-5">
      <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <div class="relative w-full sm:w-72">
          <span class="absolute inset-y-0 left-3 flex items-center text-gray-400">
            <Icon fa="search" />
          </span>
          <input
            type="text"
            v-model="karyPopup.search"
            @input="onKarySearchInput"
            placeholder="Cari NIK, Nama, Divisi, Dept..."
            class="w-full border border-gray-300 rounded pl-9 pr-3 py-1.5 text-sm focus:outline-none focus:border-blue-500"
          />
        </div>
        <div class="flex items-center gap-2 ml-auto">
          <span class="text-xs text-gray-500" v-if="karyPopup.items.length">
            Menampilkan {{ karyPopup.items.length }}{{ karyPopup.total ? ` dari ${karyPopup.total}` : '' }} data
          </span>
          <button
            type="button"
            @click="refreshKaryPopup"
            class="border border-gray-300 hover:bg-gray-100 text-gray-600 rounded px-2.5 py-1.5 text-sm"
            title="Muat ulang"
          >
            <Icon fa="rotate-right" />
          </button>
          <button
            type="button"
            @click="closeKaryPopup"
            class="border border-gray-300 hover:bg-red-50 text-gray-600 hover:text-red-600 rounded px-2.5 py-1.5 text-sm"
            title="Tutup"
          >
            <Icon fa="times" />
          </button>
        </div>
      </div>

      <div
        ref="karyPopupScrollRef"
        @scroll="onKaryPopupScroll"
        class="overflow-y-auto overflow-x-auto max-h-[340px] border border-gray-200 rounded"
      >
        <table class="w-full table-auto border-collapse text-sm">
          <thead class="sticky top-0 bg-gray-100 z-10 shadow-sm">
            <tr class="border-b border-gray-200 text-gray-700 font-semibold">
              <th class="py-2.5 px-3 text-center border-r border-gray-200 w-14">No</th>
              <th class="py-2.5 px-3 text-left border-r border-gray-200">NIK</th>
              <th class="py-2.5 px-3 text-left border-r border-gray-200">Nama Karyawan</th>
              <th class="py-2.5 px-3 text-left border-r border-gray-200">Direktorat</th>
              <th class="py-2.5 px-3 text-left border-r border-gray-200">Divisi</th>
              <th class="py-2.5 px-3 text-left">Departemen</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="karyPopup.loading && !karyPopup.items.length">
              <td colspan="6" class="py-8 text-center text-gray-500">Memuat data karyawan...</td>
            </tr>
            <tr v-else-if="karyPopup.error && !karyPopup.items.length">
              <td colspan="6" class="py-8 text-center text-red-500">{{ karyPopup.error }}</td>
            </tr>
            <tr v-else-if="!karyPopup.loading && !karyPopup.items.length">
              <td colspan="6" class="py-8 text-center text-gray-500">Tidak ada data karyawan</td>
            </tr>
            <tr
              v-for="(row, idx) in karyPopup.items"
              :key="row.id ?? idx"
              @click="selectKaryPopup(row)"
              :class="[
                'border-b border-gray-200 cursor-pointer transition-colors',
                row.id === values.f_det_id ? 'bg-blue-100 hover:bg-blue-200' : 'hover:bg-blue-50'
              ]"
            >
              <td class="py-2 px-3 text-center border-r border-gray-200 bg-gray-50">{{ idx + 1 }}</td>
              <td class="py-2 px-3 text-left border-r border-gray-200">{{ row['m_kary.nik'] || '-' }}</td>
              <td class="py-2 px-3 text-left border-r border-gray-200 font-medium">{{ row['m_kary.nama_depan'] || '-' }}</td>
              <td class="py-2 px-3 text-left border-r border-gray-200">{{ row['m_kary_dir.nama'] || '-' }}</td>
              <td class="py-2 px-3 text-left border-r border-gray-200">{{ row['m_kary_divisi.nama'] || '-' }}</td>
              <td class="py-2 px-3 text-left">{{ row['m_kary_dept.nama'] || '-' }}</td>
            </tr>
            <tr v-if="karyPopup.loadingMore">
              <td colspan="6" class="py-3 text-center text-xs text-blue-600 bg-blue-50">
                Memuat data berikutnya...
              </td>
            </tr>
            <tr v-else-if="karyPopup.items.length && !karyPopup.hasNext">
              <td colspan="6" class="py-2.5 text-center text-xs text-gray-400 bg-gray-50">
                Semua data sudah ditampilkan
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endverbatim