// script.js (Final Unified Code: All Logic)

// This listener waits until the entire webpage is loaded before running any JavaScript code.
document.addEventListener('DOMContentLoaded', () => {

    // =======================================================
    // 0. SHARED UTILITY FUNCTIONS (Used by multiple pages)
    // =======================================================
    
    // Function to update the live Total Price display on inquire.php
    function updateTotalPriceDisplay() {
        // Get the number of traveler input fields currently on the page.
        const travelerCount = document.querySelectorAll('.traveler-input').length;
        
        // Get the hidden input that stores the base price from the PHP pre-fill logic.
        const basePriceElement = document.getElementById('hiddenBasePrice');
        
        // Get the display field for the calculated total.
        const totalPriceDisplay = document.getElementById('totalPriceDisplay');
        
        // Get the display element that shows the number of people.
        const totalTravelerDisplay = document.getElementById('traveler-count');
        
        // Get the currency selector dropdown.
        const currencySelector = document.getElementById('currency-selector');

        // Make sure all necessary elements exist on the page before trying to update them.
        if (basePriceElement && totalPriceDisplay && totalTravelerDisplay) {
            // Get the base price and calculate the final total in PHP.
            const basePrice = parseFloat(basePriceElement.value) || 0;
            const total = basePrice * travelerCount;
            
            // Apply currency conversion if the selector is present.
            if (currencySelector) {
                const targetCurrency = currencySelector.value || 'PHP';
                // Use the shared conversion function to format and display the price.
                applyCurrencyConversionToElement(
                    totalPriceDisplay, 
                    total, 
                    targetCurrency
                );
            } else {
                // If no converter is present, just display the PHP price with simple formatting.
                totalPriceDisplay.value = '₱' + total.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            }
            
            // Update the visual counter showing the number of people.
            totalTravelerDisplay.textContent = travelerCount;
        }
    }

    // Function to fix the numbers (e.g., #2, #3, etc.) on the traveler inputs after one is removed.
    function reindexTravelerFields() {
        const travelers = document.querySelectorAll('.traveler-input');
        const totalTravelerHidden = document.getElementById('hidden-traveler-count');
        
        travelers.forEach((inputGroup, index) => {
            const number = index + 1;
            const span = inputGroup.querySelector('.input-group-text');
            
            // Update the label text (e.g., #2, #3, etc.)
            if (span) span.textContent = `#${number}` + (number === 1 ? ' (Main)' : '');
            
            // Make sure the first field cannot be removed.
            const removeBtn = inputGroup.querySelector('.remove-traveler-btn');
            if (number === 1) {
                if (removeBtn) removeBtn.remove();
            } 
        });
        
        // Update the hidden field and the price display after re-indexing.
        const currentTotal = document.querySelectorAll('.traveler-input').length;
        if (totalTravelerHidden) totalTravelerHidden.value = currentTotal;
        updateTotalPriceDisplay(); 
    }

    // Function to dynamically create and add a new traveler input field to the form.
    function addTravelerField(number) {
        const container = document.getElementById('traveler-list-container');
        const totalTravelerHidden = document.getElementById('hidden-traveler-count');
        const mainName = document.getElementById('mainFullName') ? document.getElementById('mainFullName').value : "Main Traveler";
        
        const inputGroup = document.createElement('div');
        inputGroup.className = 'input-group mb-2 traveler-input';
        inputGroup.id = 'traveler-' + number;

        // If this is the first (main) traveler, it's a special disabled field.
        if (number === 1) {
            inputGroup.innerHTML = `
                <span class="input-group-text">#1 (Main)</span>
                <input type="text" class="form-control" value="${mainName}" disabled>
                <input type="hidden" name="travelerName[]" value="${mainName}">
            `;
        } else {
            // For all other travelers, include a text input and a remove button.
            inputGroup.innerHTML = `
                <span class="input-group-text">#${number}</span>
                <input type="text" class="form-control" name="travelerName[]" placeholder="Full Name of Traveler #${number}" required>
                <button class="btn btn-danger remove-traveler-btn" type="button">Remove</button>
            `;
        }

        container.appendChild(inputGroup);
        
        // Update the hidden total count.
        const currentTotal = document.querySelectorAll('.traveler-input').length;
        if (totalTravelerHidden) totalTravelerHidden.value = currentTotal;
        
        // Set up the click listener for the new remove button.
        if (number !== 1) {
            inputGroup.querySelector('.remove-traveler-btn').addEventListener('click', () => {
                inputGroup.remove(); // Remove the element
                reindexTravelerFields(); // Re-number the remaining fields
            });
        }
        
        // Update the price display since the number of travelers has changed.
        updateTotalPriceDisplay();
    }


    // =======================================================
    // 1. DYNAMIC INQUIRY FORM SETUP (inquire.php)
    // =======================================================
    
    function initializeInquiryPage() {
        const initialCount = parseInt(document.getElementById('hidden-traveler-count').value);
        const addButton = document.getElementById('add-traveler-btn');
        
        // Get the main contact inputs to keep them in sync.
        const mainFullNameInput = document.getElementById('mainFullName');
        const mainHiddenInput = document.getElementById('traveler-hidden-0');
        const mainTextDisplay = document.getElementById('traveler-name-0');
        
        // Event listener to update the hidden traveler name when the user types their main contact name.
        if (mainFullNameInput && mainHiddenInput) {
            mainFullNameInput.addEventListener('input', () => {
                mainHiddenInput.value = mainFullNameInput.value;
                mainTextDisplay.value = mainFullNameInput.value;
            });
        }

        // If the form was pre-filled with more than 1 traveler (from the Custom Builder).
        if (initialCount > 1) {
            // Remove the default 'Traveler #1' field and generate the correct number of inputs.
            const defaultInput = document.getElementById('traveler-0');
            if (defaultInput) defaultInput.remove();

            for (let i = 1; i <= initialCount; i++) {
                addTravelerField(i);
            }
        } else {
            // Ensure the initial main traveler name is correctly set if the initial count is 1.
            if (mainHiddenInput && mainFullNameInput) {
                mainHiddenInput.value = mainFullNameInput.value;
            }
        }
        
        // Event listener for the "Add Another Traveler" button.
        if (addButton) {
            addButton.addEventListener('click', () => {
                // Calculate the number for the new traveler.
                const currentCount = document.querySelectorAll('.traveler-input').length;
                addTravelerField(currentCount + 1);
            });
        }
        
        // Initial price update when the page first loads.
        updateTotalPriceDisplay();
    }


    // =======================================================
    // 2. WEATHER API INTEGRATION (OpenWeatherMap)
    // =======================================================
    // NOTE: The API key is exposed in client-side code, which is a security risk.
    
    const WEATHER_API_KEY = "daaee9287916fbf2bbab9447a1cc4574"; // The secret key for the weather API.
    const CITY = "Singapore";
    
    function fetchWeather() {
        // Build the URL to call the weather service, asking for temperature in Celsius (metric).
        const url = `https://api.openweathermap.org/data/2.5/weather?q=${CITY}&appid=${WEATHER_API_KEY}&units=metric`;
        const weatherDiv = document.getElementById('weather-info'); // Target for the large weather display.

        // Use the fetch function to make the API call.
        fetch(url)
            .then(response => {
                // Check if the network call was successful (status 200).
                if (!response.ok) {
                    // Special check for an invalid API key error (status 401).
                    if (response.status === 401) {
                        throw new Error('API Key Invalid (401)');
                    }
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                // Convert the response data from the server into a JavaScript object (JSON).
                return response.json();
            })
            // Once we have the data, call the function to display it.
            .then(data => displayWeather(data))
            // Handle any errors during the fetch process.
            .catch(e => {
                console.error("Weather API Error:", e);
                
                // Failover message for the large weather display (on destinations.php).
                if (weatherDiv) {
                    weatherDiv.innerHTML = 
                        `<p class="text-danger">Weather data unavailable. Error: ${e.message}.</p>`;
                }
                
                // Failover message for the small status in the Navbar (on all pages).
                const navbarWeatherDiv = document.getElementById('navbar-weather-status');
                if (navbarWeatherDiv) {
                    navbarWeatherDiv.innerHTML = '<span class="badge bg-danger">Weather Error</span>';
                }
            });
    }

    function displayWeather(data) {
        const weatherDiv = document.getElementById('weather-info');
        const navbarWeatherDiv = document.getElementById('navbar-weather-status');

        if (data.main && data.weather && data.weather.length > 0) {
            // Extract needed data from the API response.
            const temp = data.main.temp.toFixed(1);
            const description = data.weather[0].description.toUpperCase();
            const icon = data.weather[0].icon;
            
            // URLs to fetch the weather icon images from OpenWeatherMap.
            const iconUrlLarge = `https://openweathermap.org/img/wn/${icon}@2x.png`;
            const iconUrlSmall = `https://openweathermap.org/img/wn/${icon}.png`;
            
            // A. Update the large display (on destinations.php) with temperature and description.
            if (weatherDiv) {
                weatherDiv.innerHTML = `
                    <h4 class="heading-custom text-center mb-3">CURRENT WEATHER IN SINGAPORE</h4>
                    <div class="d-flex align-items-center justify-content-center">
                        <img src="${iconUrlLarge}" alt="${description}" class="me-3" style="width: 60px;">
                        <div>
                            <p class="display-6 mb-0 text-secondary-blue">${temp}°C</p>
                            <p class="lead mb-0">${description}</p>
                        </div>
                    </div>
                `;
            }

            // B. Update the small display in the Navbar with the icon and temperature.
            if (navbarWeatherDiv) {
                navbarWeatherDiv.innerHTML = `
                    <span class="d-flex align-items-center">
                        <img src="${iconUrlSmall}" alt="${description}" style="width: 30px;">
                        <small class="ms-1">${temp}°C</small>
                    </span>
                `;
            }
        }
    }
    
    // =======================================================
    // 3. CURRENCY API INTEGRATION (ExchangeRate-API)
    // =======================================================
    // NOTE: We use hardcoded rates here instead of calling the external API constantly, which saves resources and keeps the key hidden.
    
    const EXCHANGE_RATE_API_KEY = "6f39d12a46758e6976502200"; // Secret key for the currency API (not actively used but listed for context).
    const USD_TO_PHP_RATE = 59.1154; // Base conversion rate used for calculations.

    // Fixed rates based on USD. This array is our 'cache' of rates.
    const CONVERSION_RATES_USD_BASED = {
        "USD": 1,
        "EUR": 0.8519,
        "AUD": 1.5038,
        "SGD": 1.2916,
        "JPY": 155.8148,
        "CAD": 1.3767,
        "GBP": 0.7479,
        "PHP": 59.1154
    };

    // Simple function to get the correct symbol (₱, $, €) for a currency code.
    function getCurrencySymbol(currencyCode) {
        switch (currencyCode) {
            case 'PHP': return '₱';
            case 'USD': return '$';
            case 'EUR': return '€';
            case 'GBP': return '£';
            case 'AUD': return 'A$';
            case 'SGD': return 'S$';
            case 'JPY': return '¥';
            default: return currencyCode;
        }
    }

    // CRITICAL FUNCTION: Calculates the price from PHP to the selected currency and formats it.
    function applyCurrencyConversionToElement(element, amountPHP, targetCurrency) {
        // Get the rate of the target currency (e.g., how many USD equal 1 EUR).
        const targetRateUSD = CONVERSION_RATES_USD_BASED[targetCurrency];
        
        if (!targetRateUSD) {
            // Error handling if the currency is not in our list.
            const errorMessage = `Error: ${targetCurrency} not supported.`;
            if (element.tagName === 'INPUT') {
                element.value = errorMessage;
            } else {
                 element.textContent = errorMessage;
            }
            return;
        }

        // Step 1: Convert the PHP amount to USD (amountPHP / USD_TO_PHP_RATE)
        // Step 2: Convert the new USD amount to the target currency ( * targetRateUSD)
        const convertedPrice = (amountPHP / USD_TO_PHP_RATE) * targetRateUSD;
        
        // Get the correct symbol and format the number to two decimal places (e.g., 1,000.50).
        const symbol = getCurrencySymbol(targetCurrency);
        const formattedPrice = convertedPrice.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        
        // Check if the target element is an input box (like on inquire.php) or a regular text element (like on packages.php).
        if (element.tagName === 'INPUT') {
            element.value = `${symbol} ${formattedPrice}`;
        } else {
            element.textContent = `${symbol} ${formattedPrice}`;
        }
    }

    // This function loops through all package prices on the page and updates them to the new currency.
    function applyCurrencyConversion(targetCurrency) {
        // Find all elements with the class 'price-convert' (used on packages.php).
        const individualPriceElements = document.querySelectorAll('.price-convert');
        
        individualPriceElements.forEach(element => {
            // Get the original PHP price from the HTML data attribute.
            const originalPricePHP = parseFloat(element.dataset.pricePhp);
            if (!isNaN(originalPricePHP)) {
                applyCurrencyConversionToElement(element, originalPricePHP, targetCurrency);
            }
        });
        
        // Also update the total price on the inquiry form if it exists.
        updateTotalPriceDisplay();
    }

    // Sets up the event listener for the currency dropdown and loads the last saved currency choice.
    function initializeCurrencyConverter() {
        const selector = document.getElementById('currency-selector');
        if (selector) {
            // Load the currency the user last selected (stored in browser memory).
            const savedCurrency = localStorage.getItem('selectedCurrency') || 'PHP';
            selector.value = savedCurrency;

            // Apply the conversion right away when the page loads.
            applyCurrencyConversion(savedCurrency); 

            // Add a listener so that when the user changes the dropdown, we update prices and save the new choice.
            selector.addEventListener('change', (event) => {
                const newCurrency = event.target.value;
                localStorage.setItem('selectedCurrency', newCurrency);
                applyCurrencyConversion(newCurrency);
            });
        }
    }

    // =======================================================
    // 4. DYNAMIC CARD HOVER EFFECTS (packages.php, destinations.php)
    // =======================================================
    
    // This adds a subtle zoom-in effect when the mouse hovers over the package and destination cards.
    const cards = document.querySelectorAll('.card-custom');
    cards.forEach(card => {
        // Mouse enters the card area (zoom in)
        card.addEventListener('mouseover', () => {
            card.style.transform = 'scale(1.03)';
            card.style.boxShadow = '0 10px 25px rgba(0, 0, 0, 0.2)';
        });
        // Mouse leaves the card area (zoom back out)
        card.addEventListener('mouseout', () => {
            card.style.transform = 'scale(1.0)';
            card.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.08)';
        });
    });


    // =======================================================
    // 5. CUSTOM TOUR BUILDER LOGIC (custom_builder.php)
    // =======================================================
    
    function setupCustomBuilder() {
        let totalPrice = 0; // The running total price in PHP.
        const selectedItems = []; // List of destinations the user has added.
        const totalPriceDisplay = document.getElementById('total-price');
        const selectedList = document.getElementById('selected-list');
        const inquireLink = document.getElementById('inquire-link');
        const emptyMessage = document.getElementById('empty-message');
        const destinationCards = document.querySelectorAll('.destination-card');
        const currencySelector = document.getElementById('currency-selector');

        // If the main total price display doesn't exist, we're not on the builder page, so exit.
        if (!totalPriceDisplay) { 
            return;
        }

        // Main function to recalculate and update the display.
        function updateSummary() {
            // Store the PHP total price in a data attribute for the currency converter to use.
            totalPriceDisplay.dataset.pricePhp = totalPrice.toFixed(2);
            
            const currentCurrency = currencySelector ? currencySelector.value : 'PHP';
            applyCurrencyConversion(currentCurrency); // Update the price display.

            selectedList.innerHTML = '';
            
            // Logic to update the list of selected destinations and enable/disable the 'Inquire' button.
            if (selectedItems.length === 0) {
                selectedList.appendChild(emptyMessage);
                inquireLink.classList.add('disabled');
            } else {
                inquireLink.classList.remove('disabled');
                // Loop through the selected items and build the visible list.
                selectedItems.forEach(item => {
                    const li = document.createElement('li');
                    li.textContent = `• ${item.name} (₱${item.price.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",")})`;
                    selectedList.appendChild(li);
                });
            }
            
            // Prepare the message content and encode it for the URL.
            const selectedNames = selectedItems.map(item => item.name).join(', ');
            const message = `Custom selected destinations: ${selectedNames}.`;
            
            // Set the final inquiry link, passing the total price and selected destinations via the URL.
            inquireLink.href = `inquire.php?package=Custom Tour&basePrice=${totalPrice}&message=${encodeURIComponent(message)}`;
        }

        // Loop through every destination card to set up the 'Add/Remove' button functionality.
        destinationCards.forEach(card => {
            const addButton = card.querySelector('.add-btn');
            const name = card.dataset.name;
            const price = parseFloat(card.dataset.price);

            if (addButton) {
                addButton.addEventListener('click', () => {
                    const isAdded = addButton.dataset.added === 'true';

                    if (!isAdded) {
                        // Add the item: increase total price, add to the selectedItems list, change button style.
                        totalPrice += price;
                        selectedItems.push({ name, price });
                        
                        addButton.dataset.added = 'true';
                        addButton.textContent = 'Remove from Tour';
                        addButton.classList.remove('btn-outline-custom');
                        addButton.classList.add('btn-danger');
                    } else {
                        // Remove the item: decrease total price, remove from the list, revert button style.
                        totalPrice -= price;
                        const index = selectedItems.findIndex(item => item.name === name);
                        if (index > -1) {
                            selectedItems.splice(index, 1);
                        }

                        addButton.dataset.added = 'false';
                        addButton.textContent = 'Add to Tour';
                        addButton.classList.remove('btn-danger');
                        addButton.classList.add('btn-outline-custom');
                    }
                    updateSummary(); // Recalculate and refresh the summary display.
                });
            }
        });

        updateSummary(); // Initial call to show the total price (starting at 0).
        
        if (currencySelector) {
            initializeCurrencyConverter(); 
        }
    }

    // =======================================================
    // 6. INITIALIZATION CALLS (Runs automatically when the page loads)
    // =======================================================
    
    // Check if the page has the traveler input container (meaning it's inquire.php).
    if (document.getElementById('traveler-list-container')) {
        initializeInquiryPage();
    }
    
    // Check if the currency selector exists AND the page is not the Custom Builder page.
    if (document.getElementById('currency-selector') && !document.getElementById('total-price')) {
         initializeCurrencyConverter();
    }
    
    // Check if the Custom Builder's total price display exists (meaning it is custom_builder.php).
    if (document.getElementById('total-price')) {
        setupCustomBuilder();
    }

    // Fetch weather always for the navbar display.
    fetchWeather();
});