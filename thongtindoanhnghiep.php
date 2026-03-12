<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tra Cứu Thông Tin Doanh Nghiệp Toàn Diện</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen p-4 md:p-8 font-sans text-gray-800">

    <div class="max-w-5xl mx-auto">
        <div class="text-center mb-10">
            <h1 class="text-3xl md:text-4xl font-bold text-blue-700 mb-3">Cổng Tra Cứu Doanh Nghiệp Quốc Gia</h1>
            <p class="text-gray-500 font-medium">Tìm kiếm theo Tên, Mã số thuế, Tỉnh thành và Ngành nghề</p>
        </div>

        <div class="bg-white p-6 md:p-8 rounded-2xl shadow-sm border border-gray-200 mb-8">
            <form id="searchForm" class="flex flex-col gap-4">
                <div class="flex flex-col md:flex-row gap-4">
                    <select id="searchType" class="md:w-1/4 border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 outline-none bg-gray-50 font-medium cursor-pointer transition-colors">
                        <option value="name">Tìm theo Tên Công Ty</option>
                        <option value="mst">Tìm theo Mã Số Thuế</option>
                    </select>

                    <input 
                        type="text" 
                        id="searchInput" 
                        placeholder="Nhập tên công ty (VD: Topazcons, Vingroup...)" 
                        class="flex-1 border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 outline-none transition-all"
                    >
                </div>

                <div id="filtersContainer" class="flex flex-col md:flex-row gap-4 transition-all duration-300">
                    <select id="cityFilter" class="flex-1 border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 outline-none bg-white cursor-pointer truncate">
                        <option value="">-- Tất cả Tỉnh/Thành phố --</option>
                    </select>

                    <select id="industryFilter" class="flex-1 border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 outline-none bg-white cursor-pointer truncate">
                        <option value="">-- Tất cả Ngành nghề --</option>
                    </select>
                </div>
                
                <button type="submit" class="w-full md:w-auto md:self-end mt-2 bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-10 rounded-lg transition duration-200 shadow-md hover:shadow-lg">
                    Tra Cứu Ngay
                </button>
            </form>
        </div>

        <div id="loading" class="hidden text-center py-12">
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-4 border-blue-600 border-t-transparent mb-3"></div>
            <p class="text-gray-500 font-medium animate-pulse">Đang trích xuất dữ liệu, vui lòng đợi...</p>
        </div>

        <div id="errorContainer" class="hidden bg-red-50 border-l-4 border-red-500 text-red-700 p-5 rounded-r-lg mb-6 shadow-sm font-medium"></div>

        <div id="resultContainer" class="hidden space-y-4"></div>
    </div>

    <script>
        const BASE_URL = 'https://company-info-api.onrender.com/api';
        
        async function fetchViaProxy(url) {
            const proxyUrl = `proxy.php?url=${encodeURIComponent(url)}`;
            return await fetch(proxyUrl);
        }

        const searchForm = document.getElementById('searchForm');
        const searchType = document.getElementById('searchType');
        const searchInput = document.getElementById('searchInput');
        const filtersContainer = document.getElementById('filtersContainer');
        const cityFilter = document.getElementById('cityFilter');
        const industryFilter = document.getElementById('industryFilter');
        const loadingDiv = document.getElementById('loading');
        const resultContainer = document.getElementById('resultContainer');
        const errorContainer = document.getElementById('errorContainer');

        async function loadInitialData() {
            try {
                // Tải Tỉnh Thành
                const cityRes = await fetchViaProxy(`${BASE_URL}/city`);
                if (cityRes.ok) {
                    let rawData = await cityRes.json();
                    // Tìm đúng mảng dữ liệu dù nó bị bọc trong 'data' hay 'LtsItems'
                    let cities = rawData;
                    if (rawData.success && rawData.data) rawData = rawData.data;
                    cities = rawData.LtsItems || rawData.LtsItem || rawData;
                    
                    if (Array.isArray(cities)) {
                        cities.forEach(c => {
                            if(c.Title) cityFilter.innerHTML += `<option value="${c.SolrID || c.ID}">${c.Title}</option>`;
                        });
                    }
                }

                // Tải Ngành Nghề
                const indRes = await fetchViaProxy(`${BASE_URL}/industry`);
                if (indRes.ok) {
                    let rawData = await indRes.json();
                    let industries = rawData;
                    if (rawData.success && rawData.data) rawData = rawData.data;
                    industries = rawData.LtsItems || rawData.LtsItem || rawData;

                    if (Array.isArray(industries)) {
                        industries.forEach(i => {
                            if(i.Title) industryFilter.innerHTML += `<option value="${i.SolrID || i.ID}">${i.Title}</option>`;
                        });
                    }
                }
            } catch (error) {
                console.error("Lỗi tải bộ lọc:", error);
            }
        }

        loadInitialData();

        searchType.addEventListener('change', (e) => {
            if (e.target.value === 'mst') {
                searchInput.placeholder = "Nhập chính xác mã số thuế (VD: 0316957081)...";
                searchInput.value = '';
                filtersContainer.classList.add('hidden');
                searchInput.required = true;
            } else {
                searchInput.placeholder = "Nhập tên công ty (VD: Topazcons, Vingroup)...";
                searchInput.value = '';
                filtersContainer.classList.remove('hidden');
                searchInput.required = false; 
            }
        });

        searchForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const type = searchType.value;
            const query = searchInput.value.trim();
            const city = cityFilter.value;
            const industry = industryFilter.value;

            if (type === 'name' && !query && !city && !industry) {
                showError("Vui lòng nhập tên công ty hoặc chọn ít nhất một bộ lọc.");
                return;
            }

            errorContainer.classList.add('hidden');
            resultContainer.innerHTML = '';
            resultContainer.classList.add('hidden');
            loadingDiv.classList.remove('hidden');

            try {
                let endpoint = '';
                if (type === 'mst') {
                    endpoint = `${BASE_URL}/company/${query}`;
                } else {
                    const params = new URLSearchParams();
                    if (query) params.append('k', query);
                    if (city) params.append('l', city);
                    if (industry) params.append('i', industry);
                    endpoint = `${BASE_URL}/company?${params.toString()}`;
                }

                const response = await fetchViaProxy(endpoint);
                
                if (!response.ok) {
                    throw new Error('Máy chủ API đang bảo trì hoặc gặp sự cố.');
                }
                
                // GIẢI QUYẾT LÕI JSON TẠI ĐÂY
                let rawResponse = await response.json();
                
                // Bóc tách lớp vỏ "success" và "data" của API
                let coreData = rawResponse;
                if (rawResponse.success && rawResponse.data) {
                    coreData = rawResponse.data;
                }

                if (type === 'mst') {
                    // Nếu tìm MST mà API lại trả về 1 mảng LtsItems, ta lấy phần tử đầu tiên
                    let company = coreData;
                    if (coreData.LtsItems && coreData.LtsItems.length > 0) {
                        company = coreData.LtsItems[0];
                    }
                    
                    if (!company.Title && !company.MaSoThue) {
                        throw new Error('Không tìm thấy doanh nghiệp nào với Mã Số Thuế này.');
                    }
                    renderSingleCompany(company);
                } else {
                    // Trích xuất danh sách LtsItems (có chữ 's')
                    const lts = coreData.LtsItems || coreData.LtsItem || coreData;
                    
                    if (!Array.isArray(lts) || lts.length === 0) {
                        throw new Error('Không tìm thấy doanh nghiệp nào khớp với điều kiện lọc.');
                    }
                    renderCompanyList(lts);
                }

            } catch (error) {
                showError(error.message);
            } finally {
                loadingDiv.classList.add('hidden');
            }
        });

        function renderSingleCompany(company) {
            const html = `
                <div class="bg-white p-6 md:p-8 rounded-2xl shadow-sm border border-gray-200 relative overflow-hidden">
                    <div class="absolute top-0 left-0 w-2 h-full bg-blue-500"></div>
                    <h2 class="text-2xl font-bold text-blue-800 mb-6 pb-4 border-b border-gray-100">${company.Title || 'Không rõ tên'}</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-y-5 gap-x-8 text-gray-700">
                        <div class="flex flex-col">
                            <span class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-1">Mã số thuế</span>
                            <span class="font-bold text-gray-900 text-lg flex items-center gap-2">
                                ${company.MaSoThue || 'N/A'}
                            </span>
                        </div>
                        <div class="flex flex-col">
                            <span class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-1">Đại diện pháp luật</span>
                            <span class="font-medium text-gray-900">${company.GiamDoc || company.NguoiDaiDien || 'Đang cập nhật'}</span>
                        </div>
                        <div class="flex flex-col md:col-span-2">
                            <span class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-1">Địa chỉ trụ sở</span>
                            <span class="font-medium text-gray-900">${company.DiaChiCongTy || 'Đang cập nhật'}</span>
                        </div>
                        <div class="flex flex-col">
                            <span class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-1">Tỉnh / Thành Phố</span>
                            <span class="font-medium text-gray-900">${company.TinhThanhTitle || 'Đang cập nhật'}</span>
                        </div>
                        <div class="flex flex-col">
                            <span class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-1">Ngành nghề chính</span>
                            <span class="font-medium text-gray-900">${company.NganhNgheTitle || 'Chưa phân ngành'}</span>
                        </div>
                    </div>
                </div>
            `;
            resultContainer.innerHTML = html;
            resultContainer.classList.remove('hidden');
        }

        function renderCompanyList(companies) {
            let html = `<div class="mb-4 text-gray-600 font-medium">Tìm thấy <span class="text-blue-600 font-bold text-lg">${companies.length}</span> kết quả (Trang 1):</div>`;
            html += `<div class="grid grid-cols-1 gap-4">`;

            companies.forEach(comp => {
                html += `
                    <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200 hover:shadow-md hover:border-blue-300 transition-all cursor-pointer group"
                         onclick="xemChiTietMST('${comp.MaSoThue}')" title="Bấm vào để tra cứu chi tiết">
                        <div class="flex flex-col md:flex-row md:justify-between md:items-start gap-2">
                            <h3 class="font-bold text-blue-700 text-lg group-hover:text-blue-500 transition-colors">${comp.Title || 'Tên doanh nghiệp trống'}</h3>
                            <span class="inline-block bg-blue-50 text-blue-700 text-sm px-3 py-1 rounded-md font-bold whitespace-nowrap border border-blue-100 w-fit">
                                MST: ${comp.MaSoThue}
                            </span>
                        </div>
                        <div class="mt-3 text-sm text-gray-600 space-y-2">
                            <p class="flex items-start">
                                <span class="font-semibold w-20 shrink-0">Đại diện:</span> 
                                <span>${comp.GiamDoc || comp.NguoiDaiDien || 'Đang cập nhật'}</span>
                            </p>
                            <p class="flex items-start">
                                <span class="font-semibold w-20 shrink-0">Địa chỉ:</span> 
                                <span>${comp.DiaChiCongTy || 'Đang cập nhật'}</span>
                            </p>
                        </div>
                    </div>
                `;
            });

            html += `</div>`;
            resultContainer.innerHTML = html;
            resultContainer.classList.remove('hidden');
        }

        function showError(msg) {
            errorContainer.textContent = `Lỗi: ${msg}`;
            errorContainer.classList.remove('hidden');
        }

        function xemChiTietMST(mst) {
            if (!mst) return;
            searchType.value = 'mst';
            searchInput.value = mst;
            filtersContainer.classList.add('hidden');
            window.scrollTo({ top: 0, behavior: 'smooth' });
            setTimeout(() => {
                searchForm.dispatchEvent(new Event('submit'));
            }, 300);
        }
    </script>
</body>
</html>