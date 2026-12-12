package com.example.salesfurniture.data.repository;

import android.content.Context;

import com.example.salesfurniture.BuildConfig;
import com.example.salesfurniture.data.local.CategoryEntity;
import com.example.salesfurniture.data.local.FurnitureDatabase;
import com.example.salesfurniture.data.local.ProductEntity;
import com.example.salesfurniture.data.local.SessionManager;
import com.example.salesfurniture.data.model.CashierShift;
import com.example.salesfurniture.data.model.Category;
import com.example.salesfurniture.data.model.Customer;
import com.example.salesfurniture.data.model.Order;
import com.example.salesfurniture.data.model.OrderItem;
import com.example.salesfurniture.data.model.OrderPayment;
import com.example.salesfurniture.data.model.OrderReturn;
import com.example.salesfurniture.data.model.OrderReturnItem;
import com.example.salesfurniture.data.model.Product;
import com.example.salesfurniture.data.model.ProductSalesSummary;
import com.example.salesfurniture.data.model.Purchase;
import com.example.salesfurniture.data.model.PurchaseItem;
import com.example.salesfurniture.data.model.SalesReport;
import com.example.salesfurniture.data.model.StockMovement;
import com.example.salesfurniture.data.model.Supplier;
import com.example.salesfurniture.data.model.User;
import com.example.salesfurniture.data.remote.ApiService;
import com.example.salesfurniture.data.remote.AuthInterceptor;
import com.example.salesfurniture.data.remote.LaravelApiModels.ApiResponse;
import com.example.salesfurniture.data.remote.LaravelApiModels.LaravelCashierShift;
import com.example.salesfurniture.data.remote.LaravelApiModels.LaravelCategory;
import com.example.salesfurniture.data.remote.LaravelApiModels.LaravelCustomer;
import com.example.salesfurniture.data.remote.LaravelApiModels.LaravelDashboardSummary;
import com.example.salesfurniture.data.remote.LaravelApiModels.LaravelOrder;
import com.example.salesfurniture.data.remote.LaravelApiModels.LaravelOrderReturn;
import com.example.salesfurniture.data.remote.LaravelApiModels.LaravelProduct;
import com.example.salesfurniture.data.remote.LaravelApiModels.LaravelPurchase;
import com.example.salesfurniture.data.remote.LaravelApiModels.LaravelStockMovement;
import com.example.salesfurniture.data.remote.LaravelApiModels.LaravelSupplier;
import com.example.salesfurniture.data.remote.LaravelApiModels.LaravelUser;
import com.example.salesfurniture.data.remote.LaravelApiModels.PaginatedData;
import com.example.salesfurniture.data.remote.LaravelErrorParser;
import com.example.salesfurniture.data.remote.LaravelMapper;

import java.io.File;
import java.math.BigDecimal;
import java.text.SimpleDateFormat;
import java.util.ArrayList;
import java.util.Date;
import java.util.HashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;
import java.util.UUID;
import java.util.concurrent.Executors;
import java.util.concurrent.TimeUnit;

import okhttp3.MediaType;
import okhttp3.MultipartBody;
import okhttp3.OkHttpClient;
import okhttp3.RequestBody;
import okhttp3.ResponseBody;
import okhttp3.logging.HttpLoggingInterceptor;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;
import retrofit2.Retrofit;
import retrofit2.converter.gson.GsonConverterFactory;

public class AppRepository {

    private static volatile AppRepository INSTANCE;

    private final SessionManager sessionManager;
    private final FurnitureDatabase database;
    private final ApiService apiService;
    private final boolean useMock;

    // In-Memory cache (also used for mock mode)
    private CashierShift activeShiftCache;
    private final List<Category> categoriesCache = new ArrayList<>();
    private final List<Product> productsCache = new ArrayList<>();
    private final List<Customer> customersCache = new ArrayList<>();
    private final List<Order> ordersCache = new ArrayList<>();
    private final List<Supplier> suppliersCache = new ArrayList<>();
    private final List<Purchase> purchasesCache = new ArrayList<>();
    private final List<StockMovement> stockMovementsCache = new ArrayList<>();
    private final List<User> usersCache = new ArrayList<>();

    public interface RepositoryCallback<T> {
        void onSuccess(T result);
        void onError(String message, Map<String, String> fieldErrors);
    }

    private AppRepository(Context context) {
        Context appContext = context.getApplicationContext();
        this.sessionManager = new SessionManager(appContext);
        this.database = FurnitureDatabase.getInstance(appContext);
        this.useMock = BuildConfig.USE_MOCK_DATA;

        AuthInterceptor authInterceptor = new AuthInterceptor(sessionManager);
        HttpLoggingInterceptor logging = new HttpLoggingInterceptor();
        logging.setLevel(HttpLoggingInterceptor.Level.BODY);

        OkHttpClient client = new OkHttpClient.Builder()
                .connectTimeout(15, TimeUnit.SECONDS)
                .readTimeout(20, TimeUnit.SECONDS)
                .writeTimeout(20, TimeUnit.SECONDS)
                .addInterceptor(authInterceptor)
                .addInterceptor(logging)
                .build();

        Retrofit retrofit = new Retrofit.Builder()
                .baseUrl(BuildConfig.BASE_URL)
                .client(client)
                .addConverterFactory(GsonConverterFactory.create())
                .build();

        this.apiService = retrofit.create(ApiService.class);

        if (useMock) {
            initMockData();
        }
    }

    public static AppRepository getInstance(Context context) {
        if (INSTANCE == null) {
            synchronized (AppRepository.class) {
                if (INSTANCE == null) {
                    INSTANCE = new AppRepository(context);
                }
            }
        }
        return INSTANCE;
    }

    public SessionManager getSessionManager() {
        return sessionManager;
    }

    public boolean isUseMock() {
        return useMock;
    }

    private void handleRetrofitError(Response<?> response, RepositoryCallback<?> callback) {
        if (callback == null) return;
        String errorJson = null;
        try (ResponseBody errorBody = response.errorBody()) {
            if (errorBody != null) {
                errorJson = errorBody.string();
            }
        } catch (Exception ignored) {
        }
        LaravelErrorParser.ErrorResult parsed = LaravelErrorParser.parseErrorResponse(errorJson);
        String msg = parsed.getMessage();
        if (msg == null || msg.isEmpty() || "An unexpected error occurred.".equals(msg)) {
            msg = "Request failed (" + response.code() + "): " + response.message();
        }
        callback.onError(msg, parsed.getFieldErrors());
    }

    private void handleNetworkFailure(Throwable t, RepositoryCallback<?> callback) {
        if (callback == null) return;
        String detail = t != null && t.getLocalizedMessage() != null ? t.getLocalizedMessage() : "Unable to reach Laravel server.";
        callback.onError("Network error: " + detail, new HashMap<>());
    }

    private Long parseLongOrNull(String value) {
        if (value == null || value.trim().isEmpty()) return null;
        try {
            return Long.parseLong(value.trim());
        } catch (NumberFormatException e) {
            return null;
        }
    }

    private void cacheCategoriesToRoom(List<Category> categories) {
        Executors.newSingleThreadExecutor().execute(() -> {
            List<CategoryEntity> catEntities = new ArrayList<>();
            for (Category c : categories) catEntities.add(CategoryEntity.fromDomain(c));
            database.categoryDao().deleteAll();
            database.categoryDao().insertAll(catEntities);
        });
    }

    private void cacheProductsToRoom(List<Product> products) {
        Executors.newSingleThreadExecutor().execute(() -> {
            List<ProductEntity> prodEntities = new ArrayList<>();
            for (Product p : products) prodEntities.add(ProductEntity.fromDomain(p));
            database.productDao().deleteAll();
            database.productDao().insertAll(prodEntities);
        });
    }

    private void initMockData() {
        if (sessionManager.getUser() == null) {
            User defaultAdmin = new User("usr_101", "Alex Manager", "admin@furniture.com", "admin");
            sessionManager.saveAuthSession("mock_sanctum_bearer_token_12345", defaultAdmin);
        }

        String nowStr = new SimpleDateFormat("yyyy-MM-dd HH:mm:ss", Locale.US).format(new Date());
        activeShiftCache = new CashierShift("shf_999", sessionManager.getUser().getId(), sessionManager.getUser().getName(), new BigDecimal("350.00"), nowStr);

        categoriesCache.add(new Category("cat_1", "Sofas & Couches"));
        categoriesCache.add(new Category("cat_2", "Dining Sets"));
        categoriesCache.add(new Category("cat_3", "Beds & Mattresses"));
        categoriesCache.add(new Category("cat_4", "Wardrobes & Storage"));
        categoriesCache.add(new Category("cat_5", "Office Desks & Chairs"));

        productsCache.add(new Product("p_1", "cat_1", "Sofas & Couches", "L-Shape Sectional Leather Sofa", "SOF-LTH-01", "890123456701", new BigDecimal("1299.99"), 12, 3, "https://images.unsplash.com/photo-1555041469-a586c61ea9bc"));
        productsCache.add(new Product("p_2", "cat_1", "Sofas & Couches", "Scandinavian Velvet 3-Seater Couch", "SOF-VLV-02", "890123456702", new BigDecimal("749.50"), 8, 2, "https://images.unsplash.com/photo-1493663284031-b7e3aefcae8e"));
        productsCache.add(new Product("p_3", "cat_2", "Dining Sets", "Solid Oak 6-Chair Dining Table Set", "DNG-OAK-01", "890123456703", new BigDecimal("980.00"), 4, 2, "https://images.unsplash.com/photo-1617806118233-18e1de247200"));
        productsCache.add(new Product("p_4", "cat_2", "Dining Sets", "Modern Marble Top Dining Table", "DNG-MBL-02", "890123456704", new BigDecimal("1450.00"), 2, 3, "https://images.unsplash.com/photo-1530018607912-eff2daa1bac4"));
        productsCache.add(new Product("p_5", "cat_3", "Beds & Mattresses", "King Size Storage Bed Frame", "BED-KNG-01", "890123456705", new BigDecimal("890.00"), 15, 4, "https://images.unsplash.com/photo-1505693416388-ac5ce068fe85"));
        productsCache.add(new Product("p_6", "cat_3", "Beds & Mattresses", "Orthopedic Memory Foam Mattress", "BED-MAT-02", "890123456706", new BigDecimal("499.00"), 3, 5, "https://images.unsplash.com/photo-1631049307264-da0ec9d70304"));
        productsCache.add(new Product("p_7", "cat_4", "Wardrobes & Storage", "Sliding Mirror 3-Door Wardrobe", "WRD-MIR-01", "890123456707", new BigDecimal("680.00"), 1, 2, "https://images.unsplash.com/photo-1595428774223-ef52624120d2"));
        productsCache.add(new Product("p_8", "cat_5", "Office Desks & Chairs", "Ergonomic Mesh Office Chair", "OFC-CHR-01", "890123456708", new BigDecimal("220.00"), 25, 5, "https://images.unsplash.com/photo-1580481072645-022f9a6d1273"));

        cacheCategoriesToRoom(categoriesCache);
        cacheProductsToRoom(productsCache);

        customersCache.add(new Customer("c_1", "Walk-in Customer", "000-000-0000", "walkin@store.com", "Showroom Store"));
        customersCache.add(new Customer("c_2", "Johnathan Smith", "+1-555-0192", "john.smith@email.com", "742 Evergreen Terrace, Springfield"));
        customersCache.add(new Customer("c_3", "Sarah Connor", "+1-555-0144", "sarah.c@email.com", "101 Ocean Drive, Miami FL"));
        customersCache.add(new Customer("c_4", "Michael Scott", "+1-555-0188", "michael@dundermifflin.com", "1725 Slough Avenue, Scranton PA"));

        suppliersCache.add(new Supplier("sup_1", "Nordic Timber Furniture Co.", "Lars Ulrich", "+1-800-555-4321", "orders@nordictimber.com"));
        suppliersCache.add(new Supplier("sup_2", "ComfortCraft Seating Ltd.", "Emma Watson", "+1-888-555-9876", "sales@comfortcraft.com"));

        List<OrderItem> items1 = new ArrayList<>();
        items1.add(new OrderItem("p_1", "L-Shape Sectional Leather Sofa", new BigDecimal("1299.99"), 1));
        Order order1 = new Order("ORD-2025001", "c_2", "Johnathan Smith", activeShiftCache.getId(), new BigDecimal("1299.99"), new BigDecimal("1299.99"), new BigDecimal("1299.99"), nowStr, items1);
        order1.getPayments().add(new OrderPayment("pay_1", "ORD-2025001", new BigDecimal("1299.99"), "CARD", nowStr, "TXN-982145"));
        order1.recalculateTotals();
        ordersCache.add(order1);

        List<OrderItem> items2 = new ArrayList<>();
        items2.add(new OrderItem("p_3", "Solid Oak 6-Chair Dining Table Set", new BigDecimal("980.00"), 1));
        items2.add(new OrderItem("p_8", "Ergonomic Mesh Office Chair", new BigDecimal("220.00"), 2));
        Order order2 = new Order("ORD-2025002", "c_3", "Sarah Connor", activeShiftCache.getId(), new BigDecimal("1420.00"), new BigDecimal("1420.00"), new BigDecimal("500.00"), nowStr, items2);
        order2.getPayments().add(new OrderPayment("pay_2", "ORD-2025002", new BigDecimal("500.00"), "CASH", nowStr, "DEPOSIT-CASH"));
        order2.recalculateTotals();
        ordersCache.add(order2);

        stockMovementsCache.add(new StockMovement("sm_1", "p_1", "L-Shape Sectional Leather Sofa", "SALE", -1, "ORD-2025001", nowStr));
        stockMovementsCache.add(new StockMovement("sm_2", "p_3", "Solid Oak 6-Chair Dining Table Set", "SALE", -1, "ORD-2025002", nowStr));
        stockMovementsCache.add(new StockMovement("sm_3", "p_8", "Ergonomic Mesh Office Chair", "SALE", -2, "ORD-2025002", nowStr));
        stockMovementsCache.add(new StockMovement("sm_4", "p_5", "King Size Storage Bed Frame", "PURCHASE", 10, "PO-2025-001", nowStr));
    }

    // --- Authentication ---
    public interface LoginCallback {
        void onSuccess(User user);
        void onTwoFactorRequired(String challengeToken, String maskedEmail, String message, String debugCode, boolean hasTotp);
        void onError(String message, Map<String, String> fieldErrors);
    }

    public void login(String email, String password, LoginCallback callback) {
        if (email == null || email.trim().isEmpty()) {
            Map<String, String> errors = new HashMap<>();
            errors.put("email", "The email field is required.");
            callback.onError("Validation Failed", errors);
            return;
        }
        if (password == null || password.trim().isEmpty()) {
            Map<String, String> errors = new HashMap<>();
            errors.put("password", "The password field is required.");
            callback.onError("Validation Failed", errors);
            return;
        }

        if (useMock) {
            if ("invalid@store.com".equalsIgnoreCase(email)) {
                Map<String, String> errors = new HashMap<>();
                errors.put("email", "These credentials do not match our records.");
                callback.onError("Invalid Credentials", errors);
                return;
            }
            String role = email.contains("admin") || email.contains("manager") ? "admin" : "cashier";
            if ("admin".equals(role)) {
                callback.onTwoFactorRequired("mock_2fa_token", email, "Enter the 6-digit verification code.", "123456", false);
                return;
            }
            User user = new User("usr_" + System.currentTimeMillis(), "Sam Cashier", email, role);
            sessionManager.saveAuthSession("mock_sanctum_token_" + UUID.randomUUID().toString(), user);
            callback.onSuccess(user);
            return;
        }

        apiService.login(new ApiService.LoginRequest(email.trim(), password)).enqueue(new Callback<ApiService.LoginResponse>() {
            @Override
            public void onResponse(Call<ApiService.LoginResponse> call, Response<ApiService.LoginResponse> response) {
                if (response.isSuccessful() && response.body() != null) {
                    ApiService.LoginResponse body = response.body();
                    if (body.requiresTwoFactor && body.challengeToken != null) {
                        callback.onTwoFactorRequired(
                                body.challengeToken,
                                body.maskedEmail != null ? body.maskedEmail : email.trim(),
                                body.message != null ? body.message : "Enter the 6-digit verification code sent to your email.",
                                body.debugCode != null ? body.debugCode : "",
                                body.hasTotp
                        );
                    } else if (body.token != null && body.user != null) {
                        User loggedIn = body.user;
                        loggedIn.setAvatarUrl(LaravelMapper.resolveMediaUrl(loggedIn.getAvatarUrl()));
                        sessionManager.saveAuthSession(body.token, loggedIn);
                        callback.onSuccess(loggedIn);
                    } else {
                        callback.onError("Unexpected login response from server.", new HashMap<>());
                    }
                } else {
                    handleRetrofitError(response, new RepositoryCallback<User>() {
                        @Override public void onSuccess(User result) {}
                        @Override public void onError(String message, Map<String, String> fieldErrors) {
                            callback.onError(message, fieldErrors);
                        }
                    });
                }
            }

            @Override
            public void onFailure(Call<ApiService.LoginResponse> call, Throwable t) {
                handleNetworkFailure(t, new RepositoryCallback<User>() {
                    @Override public void onSuccess(User result) {}
                    @Override public void onError(String message, Map<String, String> fieldErrors) {
                        callback.onError(message, fieldErrors);
                    }
                });
            }
        });
    }

    public void verifyTwoFactor(String challengeToken, String code, RepositoryCallback<User> callback) {
        if (code == null || code.trim().isEmpty()) {
            Map<String, String> errors = new HashMap<>();
            errors.put("code", "Please enter the 6-digit verification code.");
            callback.onError("Validation Failed", errors);
            return;
        }

        if (useMock) {
            if (!"123456".equals(code.trim())) {
                Map<String, String> errors = new HashMap<>();
                errors.put("code", "Invalid verification code (mock: 123456).");
                callback.onError("Invalid verification code.", errors);
                return;
            }
            User admin = new User("usr_" + System.currentTimeMillis(), "Alex Manager (Admin)", "admin@gmail.com", "admin");
            sessionManager.saveAuthSession("mock_sanctum_token_" + UUID.randomUUID().toString(), admin);
            callback.onSuccess(admin);
            return;
        }

        apiService.verifyTwoFactor(new ApiService.TwoFactorVerifyRequest(challengeToken, code.trim()))
                .enqueue(new Callback<ApiService.LoginResponse>() {
                    @Override
                    public void onResponse(Call<ApiService.LoginResponse> call, Response<ApiService.LoginResponse> response) {
                        if (response.isSuccessful() && response.body() != null && response.body().token != null && response.body().user != null) {
                            User loggedIn = response.body().user;
                            loggedIn.setAvatarUrl(LaravelMapper.resolveMediaUrl(loggedIn.getAvatarUrl()));
                            sessionManager.saveAuthSession(response.body().token, loggedIn);
                            callback.onSuccess(loggedIn);
                        } else {
                            handleRetrofitError(response, callback);
                        }
                    }

                    @Override
                    public void onFailure(Call<ApiService.LoginResponse> call, Throwable t) {
                        handleNetworkFailure(t, callback);
                    }
                });
    }

    public void resendTwoFactor(String challengeToken, LoginCallback callback) {
        if (useMock) {
            callback.onTwoFactorRequired(challengeToken, "ad***n@gmail.com", "A new verification code has been sent.", "123456", false);
            return;
        }

        apiService.resendTwoFactor(new ApiService.TwoFactorResendRequest(challengeToken))
                .enqueue(new Callback<ApiService.LoginResponse>() {
                    @Override
                    public void onResponse(Call<ApiService.LoginResponse> call, Response<ApiService.LoginResponse> response) {
                        if (response.isSuccessful() && response.body() != null) {
                            ApiService.LoginResponse body = response.body();
                            callback.onTwoFactorRequired(
                                    body.challengeToken != null ? body.challengeToken : challengeToken,
                                    body.maskedEmail != null ? body.maskedEmail : "",
                                    body.message != null ? body.message : "A new verification code has been sent.",
                                    body.debugCode != null ? body.debugCode : "",
                                    body.hasTotp
                            );
                        } else {
                            handleRetrofitError(response, new RepositoryCallback<User>() {
                                @Override public void onSuccess(User result) {}
                                @Override public void onError(String message, Map<String, String> fieldErrors) {
                                    callback.onError(message, fieldErrors);
                                }
                            });
                        }
                    }

                    @Override
                    public void onFailure(Call<ApiService.LoginResponse> call, Throwable t) {
                        handleNetworkFailure(t, new RepositoryCallback<User>() {
                            @Override public void onSuccess(User result) {}
                            @Override public void onError(String message, Map<String, String> fieldErrors) {
                                callback.onError(message, fieldErrors);
                            }
                        });
                    }
                });
    }

    public void logout() {
        if (!useMock && sessionManager.isLoggedIn()) {
            apiService.logout().enqueue(new Callback<Void>() {
                @Override
                public void onResponse(Call<Void> call, Response<Void> response) {}

                @Override
                public void onFailure(Call<Void> call, Throwable t) {}
            });
        }
        sessionManager.clearSession();
        activeShiftCache = null;
        categoriesCache.clear();
        productsCache.clear();
        customersCache.clear();
        ordersCache.clear();
        suppliersCache.clear();
        purchasesCache.clear();
        stockMovementsCache.clear();
        usersCache.clear();
    }

    // --- Profile & Account Management ---
    public void refreshProfile(RepositoryCallback<User> callback) {
        if (useMock) {
            if (callback != null) callback.onSuccess(sessionManager.getUser());
            return;
        }
        apiService.me().enqueue(new Callback<ApiResponse<LaravelUser>>() {
            @Override
            public void onResponse(Call<ApiResponse<LaravelUser>> call, Response<ApiResponse<LaravelUser>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null) {
                    User updated = LaravelMapper.toUser(response.body().data);
                    String token = sessionManager.getToken();
                    if (token != null) {
                        sessionManager.saveAuthSession(token, updated);
                    }
                    if (callback != null) callback.onSuccess(updated);
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<LaravelUser>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    public void updateProfile(String name, String email, File avatarFile, boolean removeAvatar, RepositoryCallback<User> callback) {
        if (name == null || name.trim().isEmpty()) {
            Map<String, String> errors = new HashMap<>();
            errors.put("name", "Name is required.");
            callback.onError("Validation Error", errors);
            return;
        }
        if (email == null || email.trim().isEmpty()) {
            Map<String, String> errors = new HashMap<>();
            errors.put("email", "Email is required.");
            callback.onError("Validation Error", errors);
            return;
        }

        if (useMock) {
            User current = sessionManager.getUser();
            if (current != null) {
                current.setName(name.trim());
                current.setEmail(email.trim());
                if (removeAvatar) current.setAvatarUrl("");
                sessionManager.saveAuthSession(sessionManager.getToken(), current);
                callback.onSuccess(current);
            }
            return;
        }

        MediaType textType = MediaType.parse("text/plain");
        RequestBody nameBody = RequestBody.create(name.trim(), textType);
        RequestBody emailBody = RequestBody.create(email.trim(), textType);
        RequestBody removeBody = RequestBody.create(removeAvatar ? "1" : "0", textType);

        MultipartBody.Part avatarPart = null;
        if (avatarFile != null && avatarFile.exists()) {
            RequestBody fileBody = RequestBody.create(avatarFile, MediaType.parse("image/jpeg"));
            avatarPart = MultipartBody.Part.createFormData("avatar", avatarFile.getName(), fileBody);
        }

        apiService.updateProfile(nameBody, emailBody, removeBody, avatarPart).enqueue(new Callback<ApiResponse<LaravelUser>>() {
            @Override
            public void onResponse(Call<ApiResponse<LaravelUser>> call, Response<ApiResponse<LaravelUser>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null) {
                    User updated = LaravelMapper.toUser(response.body().data);
                    String token = sessionManager.getToken();
                    if (token != null) {
                        sessionManager.saveAuthSession(token, updated);
                    }
                    callback.onSuccess(updated);
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<LaravelUser>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    public void updatePassword(String currentPassword, String newPassword, String confirmPassword, RepositoryCallback<String> callback) {
        if (currentPassword == null || currentPassword.isEmpty()) {
            Map<String, String> errors = new HashMap<>();
            errors.put("current_password", "Current password is required.");
            callback.onError("Validation Error", errors);
            return;
        }
        if (newPassword == null || newPassword.length() < 6) {
            Map<String, String> errors = new HashMap<>();
            errors.put("password", "New password must be at least 6 characters.");
            callback.onError("Validation Error", errors);
            return;
        }
        if (!newPassword.equals(confirmPassword)) {
            Map<String, String> errors = new HashMap<>();
            errors.put("password_confirmation", "Password confirmation does not match.");
            callback.onError("Validation Error", errors);
            return;
        }

        if (useMock) {
            callback.onSuccess("Password updated successfully.");
            return;
        }

        Map<String, Object> body = new HashMap<>();
        body.put("current_password", currentPassword);
        body.put("password", newPassword);
        body.put("password_confirmation", confirmPassword);

        apiService.updatePassword(body).enqueue(new Callback<ApiResponse<Object>>() {
            @Override
            public void onResponse(Call<ApiResponse<Object>> call, Response<ApiResponse<Object>> response) {
                if (response.isSuccessful()) {
                    callback.onSuccess("Password updated successfully.");
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<Object>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    public List<User> getUsers() {
        return new ArrayList<>(usersCache);
    }

    public void refreshUsers(RepositoryCallback<List<User>> callback) {
        if (useMock) {
            if (callback != null) callback.onSuccess(new ArrayList<>(usersCache));
            return;
        }
        apiService.getUsers().enqueue(new Callback<ApiResponse<List<LaravelUser>>>() {
            @Override
            public void onResponse(Call<ApiResponse<List<LaravelUser>>> call, Response<ApiResponse<List<LaravelUser>>> response) {
                if (response.isSuccessful() && response.body() != null) {
                    List<User> mapped = LaravelMapper.toUsers(response.body().data);
                    usersCache.clear();
                    usersCache.addAll(mapped);
                    if (callback != null) callback.onSuccess(new ArrayList<>(usersCache));
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<List<LaravelUser>>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    public void createUser(String name, String email, String password, String role, RepositoryCallback<User> callback) {
        if (name == null || name.trim().isEmpty()) {
            Map<String, String> errors = new HashMap<>();
            errors.put("name", "Name is required.");
            callback.onError("Validation Error", errors);
            return;
        }
        if (email == null || email.trim().isEmpty()) {
            Map<String, String> errors = new HashMap<>();
            errors.put("email", "Email is required.");
            callback.onError("Validation Error", errors);
            return;
        }
        if (password == null || password.length() < 6) {
            Map<String, String> errors = new HashMap<>();
            errors.put("password", "Password must be at least 6 characters.");
            callback.onError("Validation Error", errors);
            return;
        }

        if (useMock) {
            User created = new User("usr_" + System.currentTimeMillis(), name.trim(), email.trim(), role);
            usersCache.add(0, created);
            callback.onSuccess(created);
            return;
        }

        Map<String, Object> body = new HashMap<>();
        body.put("name", name.trim());
        body.put("email", email.trim());
        body.put("password", password);
        body.put("role", role != null ? role.toLowerCase(Locale.US) : "cashier");

        apiService.createUser(body).enqueue(new Callback<ApiResponse<LaravelUser>>() {
            @Override
            public void onResponse(Call<ApiResponse<LaravelUser>> call, Response<ApiResponse<LaravelUser>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null) {
                    User created = LaravelMapper.toUser(response.body().data);
                    usersCache.add(0, created);
                    callback.onSuccess(created);
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<LaravelUser>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    public void updateUser(String id, String name, String email, String password, String role, RepositoryCallback<User> callback) {
        if (name == null || name.trim().isEmpty()) {
            Map<String, String> errors = new HashMap<>();
            errors.put("name", "Name is required.");
            callback.onError("Validation Error", errors);
            return;
        }
        if (email == null || email.trim().isEmpty()) {
            Map<String, String> errors = new HashMap<>();
            errors.put("email", "Email is required.");
            callback.onError("Validation Error", errors);
            return;
        }

        if (useMock) {
            for (User u : usersCache) {
                if (u.getId().equals(id)) {
                    u.setName(name.trim());
                    u.setEmail(email.trim());
                    u.setRole(role);
                    callback.onSuccess(u);
                    return;
                }
            }
            callback.onError("User not found.", new HashMap<>());
            return;
        }

        Map<String, Object> body = new HashMap<>();
        body.put("name", name.trim());
        body.put("email", email.trim());
        body.put("role", role != null ? role.toLowerCase(Locale.US) : "cashier");
        if (password != null && !password.isEmpty()) {
            body.put("password", password);
        }

        apiService.updateUser(id, body).enqueue(new Callback<ApiResponse<LaravelUser>>() {
            @Override
            public void onResponse(Call<ApiResponse<LaravelUser>> call, Response<ApiResponse<LaravelUser>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null) {
                    User updated = LaravelMapper.toUser(response.body().data);
                    for (int i = 0; i < usersCache.size(); i++) {
                        if (usersCache.get(i).getId().equals(updated.getId())) {
                            usersCache.set(i, updated);
                            break;
                        }
                    }
                    User current = sessionManager.getUser();
                    if (current != null && current.getId().equals(updated.getId())) {
                        sessionManager.saveAuthSession(sessionManager.getToken(), updated);
                    }
                    callback.onSuccess(updated);
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<LaravelUser>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    public void deleteUser(String id, RepositoryCallback<Boolean> callback) {
        if (useMock) {
            usersCache.removeIf(u -> u.getId().equals(id));
            callback.onSuccess(true);
            return;
        }

        apiService.deleteUser(id).enqueue(new Callback<ApiResponse<Object>>() {
            @Override
            public void onResponse(Call<ApiResponse<Object>> call, Response<ApiResponse<Object>> response) {
                if (response.isSuccessful()) {
                    usersCache.removeIf(u -> u.getId().equals(id));
                    callback.onSuccess(true);
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<Object>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    // --- Shifts ---
    public CashierShift getActiveShift() {
        return activeShiftCache;
    }

    public void refreshActiveShift(RepositoryCallback<CashierShift> callback) {
        if (useMock) {
            if (callback != null) callback.onSuccess(activeShiftCache);
            return;
        }
        apiService.getCurrentShift().enqueue(new Callback<ApiResponse<LaravelCashierShift>>() {
            @Override
            public void onResponse(Call<ApiResponse<LaravelCashierShift>> call, Response<ApiResponse<LaravelCashierShift>> response) {
                if (response.isSuccessful() && response.body() != null) {
                    CashierShift mapped = LaravelMapper.toCashierShift(response.body().data);
                    activeShiftCache = mapped;
                    sessionManager.setActiveShiftId(mapped != null ? mapped.getId() : null);
                    if (callback != null) callback.onSuccess(mapped);
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<LaravelCashierShift>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    public void openShift(BigDecimal openingCash, RepositoryCallback<CashierShift> callback) {
        if (openingCash == null || openingCash.compareTo(BigDecimal.ZERO) < 0) {
            Map<String, String> errors = new HashMap<>();
            errors.put("openingCash", "Opening cash must be 0 or greater.");
            callback.onError("Validation Error", errors);
            return;
        }

        if (useMock) {
            String nowStr = new SimpleDateFormat("yyyy-MM-dd HH:mm:ss", Locale.US).format(new Date());
            User user = sessionManager.getUser();
            String userId = user != null ? user.getId() : "usr_101";
            String userName = user != null ? user.getName() : "Staff";

            activeShiftCache = new CashierShift("shf_" + System.currentTimeMillis(), userId, userName, openingCash, nowStr);
            sessionManager.setActiveShiftId(activeShiftCache.getId());
            callback.onSuccess(activeShiftCache);
            return;
        }

        Map<String, Object> body = new HashMap<>();
        body.put("opening_cash", openingCash);
        apiService.openShift(body).enqueue(new Callback<ApiResponse<LaravelCashierShift>>() {
            @Override
            public void onResponse(Call<ApiResponse<LaravelCashierShift>> call, Response<ApiResponse<LaravelCashierShift>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null) {
                    CashierShift shift = LaravelMapper.toCashierShift(response.body().data);
                    activeShiftCache = shift;
                    sessionManager.setActiveShiftId(shift != null ? shift.getId() : null);
                    callback.onSuccess(shift);
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<LaravelCashierShift>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    public void closeShift(BigDecimal countedCash, String discrepancyNote, RepositoryCallback<CashierShift> callback) {
        if (activeShiftCache == null || !activeShiftCache.isOpen()) {
            callback.onError("No active shift found.", new HashMap<>());
            return;
        }
        if (countedCash == null) {
            Map<String, String> errors = new HashMap<>();
            errors.put("closingCash", "Counted cash is required.");
            callback.onError("Validation Error", errors);
            return;
        }

        BigDecimal variance = countedCash.subtract(activeShiftCache.getExpectedCash());
        if (variance.compareTo(BigDecimal.ZERO) != 0 && (discrepancyNote == null || discrepancyNote.trim().isEmpty())) {
            Map<String, String> errors = new HashMap<>();
            errors.put("discrepancyNote", "Discrepancy note is required when counted cash differs from expected cash.");
            callback.onError("Validation Error", errors);
            return;
        }

        if (useMock) {
            String nowStr = new SimpleDateFormat("yyyy-MM-dd HH:mm:ss", Locale.US).format(new Date());
            activeShiftCache.setClosingCash(countedCash);
            activeShiftCache.setDiscrepancyNote(discrepancyNote != null ? discrepancyNote : "");
            activeShiftCache.setStatus("CLOSED");
            activeShiftCache.setClosedAt(nowStr);

            CashierShift closed = activeShiftCache;
            activeShiftCache = null;
            sessionManager.setActiveShiftId(null);
            callback.onSuccess(closed);
            return;
        }

        Map<String, Object> body = new HashMap<>();
        body.put("counted_cash", countedCash);
        if (discrepancyNote != null && !discrepancyNote.trim().isEmpty()) {
            body.put("discrepancy_note", discrepancyNote.trim());
        }

        apiService.closeShift(activeShiftCache.getId(), body).enqueue(new Callback<ApiResponse<LaravelCashierShift>>() {
            @Override
            public void onResponse(Call<ApiResponse<LaravelCashierShift>> call, Response<ApiResponse<LaravelCashierShift>> response) {
                if (response.isSuccessful() && response.body() != null) {
                    CashierShift closed = LaravelMapper.toCashierShift(response.body().data);
                    activeShiftCache = null;
                    sessionManager.setActiveShiftId(null);
                    callback.onSuccess(closed);
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<LaravelCashierShift>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    // --- Categories & Products ---
    public List<Category> getCategories() {
        return new ArrayList<>(categoriesCache);
    }

    public void refreshCategories(RepositoryCallback<List<Category>> callback) {
        if (useMock) {
            if (callback != null) callback.onSuccess(new ArrayList<>(categoriesCache));
            return;
        }
        apiService.getCategories().enqueue(new Callback<ApiResponse<List<LaravelCategory>>>() {
            @Override
            public void onResponse(Call<ApiResponse<List<LaravelCategory>>> call, Response<ApiResponse<List<LaravelCategory>>> response) {
                if (response.isSuccessful() && response.body() != null) {
                    List<Category> mapped = LaravelMapper.toCategories(response.body().data);
                    categoriesCache.clear();
                    categoriesCache.addAll(mapped);
                    cacheCategoriesToRoom(mapped);
                    if (callback != null) callback.onSuccess(new ArrayList<>(categoriesCache));
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<List<LaravelCategory>>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    public void addCategory(String name, RepositoryCallback<Category> callback) {
        if (name == null || name.trim().isEmpty()) {
            Map<String, String> errors = new HashMap<>();
            errors.put("name", "Category name is required.");
            callback.onError("Validation Error", errors);
            return;
        }
        if (useMock) {
            Category c = new Category("cat_" + System.currentTimeMillis(), name.trim());
            categoriesCache.add(c);
            callback.onSuccess(c);
            return;
        }

        Map<String, Object> body = new HashMap<>();
        body.put("name", name.trim());
        apiService.createCategory(body).enqueue(new Callback<ApiResponse<LaravelCategory>>() {
            @Override
            public void onResponse(Call<ApiResponse<LaravelCategory>> call, Response<ApiResponse<LaravelCategory>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null) {
                    Category created = LaravelMapper.toCategory(response.body().data);
                    categoriesCache.add(0, created);
                    cacheCategoriesToRoom(categoriesCache);
                    callback.onSuccess(created);
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<LaravelCategory>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    public List<Product> getProducts() {
        return new ArrayList<>(productsCache);
    }

    public void refreshProducts(RepositoryCallback<List<Product>> callback) {
        if (useMock) {
            if (callback != null) callback.onSuccess(new ArrayList<>(productsCache));
            return;
        }
        apiService.getProducts().enqueue(new Callback<ApiResponse<List<LaravelProduct>>>() {
            @Override
            public void onResponse(Call<ApiResponse<List<LaravelProduct>>> call, Response<ApiResponse<List<LaravelProduct>>> response) {
                if (response.isSuccessful() && response.body() != null) {
                    List<Product> mapped = LaravelMapper.toProducts(response.body().data);
                    productsCache.clear();
                    productsCache.addAll(mapped);
                    cacheProductsToRoom(mapped);
                    if (callback != null) callback.onSuccess(new ArrayList<>(productsCache));
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<List<LaravelProduct>>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    public Product getProductByBarcode(String barcode) {
        if (barcode == null) return null;
        String query = barcode.trim();
        if (query.isEmpty()) return null;

        for (Product p : productsCache) {
            if (p.getBarcode() != null && query.equalsIgnoreCase(p.getBarcode().trim())) {
                return p;
            }
        }
        for (Product p : productsCache) {
            if (p.getSku() != null && query.equalsIgnoreCase(p.getSku().trim())) {
                return p;
            }
        }
        return null;
    }

    public void saveProduct(Product p, RepositoryCallback<Product> callback) {
        if (p.getName() == null || p.getName().trim().isEmpty()) {
            Map<String, String> errors = new HashMap<>();
            errors.put("name", "Product name is required.");
            callback.onError("Validation Error", errors);
            return;
        }
        if (p.getPrice() == null || p.getPrice().compareTo(BigDecimal.ZERO) <= 0) {
            Map<String, String> errors = new HashMap<>();
            errors.put("price", "Product price must be greater than 0.");
            callback.onError("Validation Error", errors);
            return;
        }

        if (useMock) {
            int index = -1;
            for (int i = 0; i < productsCache.size(); i++) {
                if (productsCache.get(i).getId().equals(p.getId())) {
                    index = i;
                    break;
                }
            }
            if (index >= 0) {
                productsCache.set(index, p);
            } else {
                if (p.getId() == null || p.getId().isEmpty()) {
                    p.setId("p_" + System.currentTimeMillis());
                }
                productsCache.add(p);
            }
            callback.onSuccess(p);
            return;
        }

        Map<String, Object> body = new HashMap<>();
        body.put("name", p.getName().trim());
        Long catId = parseLongOrNull(p.getCategoryId());
        if (catId != null) body.put("category_id", catId);
        body.put("price", p.getPrice());
        body.put("stock", p.getStockQuantity());
        if (p.getSku() != null && !p.getSku().trim().isEmpty()) body.put("sku", p.getSku().trim());
        if (p.getBarcode() != null && !p.getBarcode().trim().isEmpty()) body.put("barcode", p.getBarcode().trim());
        body.put("reorder_level", p.getReorderLevel());

        boolean isUpdate = p.getId() != null && !p.getId().trim().isEmpty();
        Call<ApiResponse<LaravelProduct>> call = isUpdate
                ? apiService.updateProduct(p.getId(), body)
                : apiService.createProduct(body);

        call.enqueue(new Callback<ApiResponse<LaravelProduct>>() {
            @Override
            public void onResponse(Call<ApiResponse<LaravelProduct>> call, Response<ApiResponse<LaravelProduct>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null) {
                    Product saved = LaravelMapper.toProduct(response.body().data);
                    int index = -1;
                    for (int i = 0; i < productsCache.size(); i++) {
                        if (productsCache.get(i).getId().equals(saved.getId())) {
                            index = i;
                            break;
                        }
                    }
                    if (index >= 0) {
                        productsCache.set(index, saved);
                    } else {
                        productsCache.add(0, saved);
                    }
                    cacheProductsToRoom(productsCache);
                    callback.onSuccess(saved);
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<LaravelProduct>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    // --- Customers ---
    public List<Customer> getCustomers() {
        return new ArrayList<>(customersCache);
    }

    public void refreshCustomers(RepositoryCallback<List<Customer>> callback) {
        if (useMock) {
            if (callback != null) callback.onSuccess(new ArrayList<>(customersCache));
            return;
        }
        apiService.getCustomers(100).enqueue(new Callback<ApiResponse<PaginatedData<LaravelCustomer>>>() {
            @Override
            public void onResponse(Call<ApiResponse<PaginatedData<LaravelCustomer>>> call, Response<ApiResponse<PaginatedData<LaravelCustomer>>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null) {
                    List<Customer> mapped = LaravelMapper.toCustomers(response.body().data.data);
                    customersCache.clear();
                    customersCache.addAll(mapped);
                    if (callback != null) callback.onSuccess(new ArrayList<>(customersCache));
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<PaginatedData<LaravelCustomer>>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    public void addCustomer(Customer c, RepositoryCallback<Customer> callback) {
        if (c.getName() == null || c.getName().trim().isEmpty()) {
            Map<String, String> errors = new HashMap<>();
            errors.put("name", "Customer name is required.");
            callback.onError("Validation Error", errors);
            return;
        }
        if (useMock) {
            if (c.getId() == null || c.getId().isEmpty()) {
                c.setId("c_" + System.currentTimeMillis());
            }
            customersCache.add(c);
            callback.onSuccess(c);
            return;
        }

        Map<String, Object> body = new HashMap<>();
        body.put("name", c.getName().trim());
        if (c.getPhone() != null && !c.getPhone().trim().isEmpty()) body.put("phone", c.getPhone().trim());
        if (c.getEmail() != null && !c.getEmail().trim().isEmpty()) body.put("email", c.getEmail().trim());
        if (c.getAddress() != null && !c.getAddress().trim().isEmpty()) body.put("address", c.getAddress().trim());

        apiService.createCustomer(body).enqueue(new Callback<ApiResponse<LaravelCustomer>>() {
            @Override
            public void onResponse(Call<ApiResponse<LaravelCustomer>> call, Response<ApiResponse<LaravelCustomer>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null) {
                    Customer created = LaravelMapper.toCustomer(response.body().data);
                    customersCache.add(0, created);
                    callback.onSuccess(created);
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<LaravelCustomer>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    // --- Orders, Payments & Returns ---
    public List<Order> getOrders() {
        return new ArrayList<>(ordersCache);
    }

    public void refreshOrders(RepositoryCallback<List<Order>> callback) {
        if (useMock) {
            if (callback != null) callback.onSuccess(new ArrayList<>(ordersCache));
            return;
        }
        apiService.getOrders(100).enqueue(new Callback<ApiResponse<PaginatedData<LaravelOrder>>>() {
            @Override
            public void onResponse(Call<ApiResponse<PaginatedData<LaravelOrder>>> call, Response<ApiResponse<PaginatedData<LaravelOrder>>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null) {
                    List<Order> mapped = LaravelMapper.toOrders(response.body().data.data);
                    ordersCache.clear();
                    ordersCache.addAll(mapped);
                    if (callback != null) callback.onSuccess(new ArrayList<>(ordersCache));
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<PaginatedData<LaravelOrder>>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    public void createOrder(Order order, BigDecimal initialPaymentAmount, String paymentMethod, String paymentRef, RepositoryCallback<Order> callback) {
        if (activeShiftCache == null || !activeShiftCache.isOpen()) {
            callback.onError("Shift Gate: Cannot create POS sale without an open cashier shift.", new HashMap<>());
            return;
        }
        if (order.getItems() == null || order.getItems().isEmpty()) {
            callback.onError("Cart is empty. Add furniture items to proceed.", new HashMap<>());
            return;
        }

        if (useMock) {
            for (OrderItem item : order.getItems()) {
                for (Product p : productsCache) {
                    if (p.getId().equals(item.getProductId()) && p.getStockQuantity() < item.getQuantity()) {
                        callback.onError("Stock exceeded for " + p.getName() + ". Available: " + p.getStockQuantity(), new HashMap<>());
                        return;
                    }
                }
            }
            String nowStr = new SimpleDateFormat("yyyy-MM-dd HH:mm:ss", Locale.US).format(new Date());
            for (OrderItem item : order.getItems()) {
                for (Product p : productsCache) {
                    if (p.getId().equals(item.getProductId())) {
                        p.setStockQuantity(p.getStockQuantity() - item.getQuantity());
                        stockMovementsCache.add(0, new StockMovement("sm_" + System.currentTimeMillis(), p.getId(), p.getName(), "SALE", -item.getQuantity(), order.getOrderNumber(), nowStr));
                        break;
                    }
                }
            }
            order.setShiftId(activeShiftCache.getId());
            order.setCreatedAt(nowStr);
            order.recalculateTotals();
            if (initialPaymentAmount != null && initialPaymentAmount.compareTo(BigDecimal.ZERO) > 0) {
                OrderPayment payment = new OrderPayment("pay_" + System.currentTimeMillis(), order.getOrderNumber(), initialPaymentAmount, paymentMethod, nowStr, paymentRef != null ? paymentRef : "POS-PAYMENT");
                order.getPayments().add(payment);
                order.recalculateTotals();
                activeShiftCache.setTotalSalesCount(activeShiftCache.getTotalSalesCount() + 1);
                activeShiftCache.setTotalSalesAmount(activeShiftCache.getTotalSalesAmount().add(initialPaymentAmount));
                if ("CASH".equalsIgnoreCase(paymentMethod)) {
                    activeShiftCache.setExpectedCash(activeShiftCache.getExpectedCash().add(initialPaymentAmount));
                }
            }
            ordersCache.add(0, order);
            callback.onSuccess(order);
            return;
        }

        Map<String, Object> body = new HashMap<>();
        Long customerId = parseLongOrNull(order.getCustomerId());
        if (customerId != null) {
            body.put("customer_id", customerId);
        }
        if (order.getCustomerName() != null && !order.getCustomerName().trim().isEmpty()) {
            body.put("customer_name", order.getCustomerName().trim());
        }
        if (order.getShippingAddress() != null && !order.getShippingAddress().trim().isEmpty()) {
            body.put("shipping_address", order.getShippingAddress().trim());
        }
        body.put("payment_method", paymentMethod != null ? paymentMethod.toLowerCase(Locale.US) : "cash");
        if (initialPaymentAmount != null) {
            body.put("amount_paid", initialPaymentAmount);
        }

        List<Map<String, Object>> itemsPayload = new ArrayList<>();
        for (OrderItem item : order.getItems()) {
            Long productId = parseLongOrNull(item.getProductId());
            if (productId == null) continue;
            Map<String, Object> itemMap = new HashMap<>();
            itemMap.put("product_id", productId);
            itemMap.put("quantity", item.getQuantity());
            itemsPayload.add(itemMap);
        }
        body.put("items", itemsPayload);

        apiService.createOrder(body).enqueue(new Callback<ApiResponse<LaravelOrder>>() {
            @Override
            public void onResponse(Call<ApiResponse<LaravelOrder>> call, Response<ApiResponse<LaravelOrder>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null) {
                    Order created = LaravelMapper.toOrder(response.body().data);
                    ordersCache.add(0, created);
                    refreshProducts(null);
                    refreshActiveShift(null);
                    callback.onSuccess(created);
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<LaravelOrder>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    public void recordOrderPayment(String orderNumber, BigDecimal amount, String method, String reference, RepositoryCallback<Order> callback) {
        if (amount == null || amount.compareTo(BigDecimal.ZERO) <= 0) {
            Map<String, String> errors = new HashMap<>();
            errors.put("amount", "Payment amount must be greater than 0.");
            callback.onError("Validation Error", errors);
            return;
        }

        if (useMock) {
            Order target = null;
            for (Order o : ordersCache) {
                if (o.getOrderNumber().equalsIgnoreCase(orderNumber)) {
                    target = o;
                    break;
                }
            }
            if (target == null) {
                callback.onError("Order not found.", new HashMap<>());
                return;
            }
            if (amount.compareTo(target.getBalanceDue()) > 0) {
                Map<String, String> errors = new HashMap<>();
                errors.put("amount", "Payment amount exceeds balance due (" + target.getBalanceDue() + ")");
                callback.onError("Validation Error", errors);
                return;
            }
            String nowStr = new SimpleDateFormat("yyyy-MM-dd HH:mm:ss", Locale.US).format(new Date());
            OrderPayment payment = new OrderPayment("pay_" + System.currentTimeMillis(), orderNumber, amount, method, nowStr, reference);
            target.getPayments().add(payment);
            target.recalculateTotals();
            if (activeShiftCache != null && activeShiftCache.isOpen()) {
                activeShiftCache.setTotalSalesAmount(activeShiftCache.getTotalSalesAmount().add(amount));
                if ("CASH".equalsIgnoreCase(method)) {
                    activeShiftCache.setExpectedCash(activeShiftCache.getExpectedCash().add(amount));
                }
            }
            callback.onSuccess(target);
            return;
        }

        Map<String, Object> body = new HashMap<>();
        body.put("amount", amount);
        body.put("payment_method", method != null ? method.toLowerCase(Locale.US) : "cash");
        if (reference != null && !reference.trim().isEmpty()) {
            body.put("reference", reference.trim());
        }

        apiService.recordPayment(orderNumber, body).enqueue(new Callback<ApiResponse<LaravelOrder>>() {
            @Override
            public void onResponse(Call<ApiResponse<LaravelOrder>> call, Response<ApiResponse<LaravelOrder>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null) {
                    Order updated = LaravelMapper.toOrder(response.body().data);
                    for (int i = 0; i < ordersCache.size(); i++) {
                        if (ordersCache.get(i).getOrderNumber().equals(updated.getOrderNumber())) {
                            ordersCache.set(i, updated);
                            break;
                        }
                    }
                    refreshActiveShift(null);
                    callback.onSuccess(updated);
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<LaravelOrder>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    public void processOrderReturn(String orderNumber, String reason, List<OrderReturnItem> returnItems, RepositoryCallback<OrderReturn> callback) {
        if (returnItems == null || returnItems.isEmpty()) {
            callback.onError("No items selected for return.", new HashMap<>());
            return;
        }
        if (reason == null || reason.trim().isEmpty()) {
            Map<String, String> errors = new HashMap<>();
            errors.put("reason", "Return reason is required.");
            callback.onError("Validation Error", errors);
            return;
        }

        if (useMock) {
            Order target = null;
            for (Order o : ordersCache) {
                if (o.getOrderNumber().equalsIgnoreCase(orderNumber)) {
                    target = o;
                    break;
                }
            }
            if (target == null) {
                callback.onError("Order not found.", new HashMap<>());
                return;
            }
            String nowStr = new SimpleDateFormat("yyyy-MM-dd HH:mm:ss", Locale.US).format(new Date());
            BigDecimal totalRefund = BigDecimal.ZERO;
            for (OrderReturnItem item : returnItems) {
                totalRefund = totalRefund.add(item.getSubtotalRefund());
                for (Product p : productsCache) {
                    if (p.getId().equals(item.getProductId())) {
                        p.setStockQuantity(p.getStockQuantity() + item.getQuantityReturned());
                        stockMovementsCache.add(0, new StockMovement("sm_" + System.currentTimeMillis(), p.getId(), p.getName(), "RETURN", item.getQuantityReturned(), "RET-" + orderNumber, nowStr));
                        break;
                    }
                }
            }
            OrderReturn orderReturn = new OrderReturn("ret_" + System.currentTimeMillis(), orderNumber, reason, totalRefund, nowStr, returnItems);
            target.getReturns().add(orderReturn);
            target.setStatus("RETURNED");
            target.recalculateTotals();
            callback.onSuccess(orderReturn);
            return;
        }

        Map<String, Object> body = new HashMap<>();
        body.put("reason", reason.trim());
        body.put("refund_method", "cash");

        List<Map<String, Object>> itemsPayload = new ArrayList<>();
        for (OrderReturnItem item : returnItems) {
            Long orderItemId = parseLongOrNull(item.getOrderItemId());
            if (orderItemId == null) continue;
            Map<String, Object> itemMap = new HashMap<>();
            itemMap.put("order_item_id", orderItemId);
            itemMap.put("quantity", item.getQuantityReturned());
            itemMap.put("restock_quantity", item.getQuantityReturned());
            itemsPayload.add(itemMap);
        }
        body.put("items", itemsPayload);

        apiService.processReturn(orderNumber, body).enqueue(new Callback<ApiResponse<LaravelOrderReturn>>() {
            @Override
            public void onResponse(Call<ApiResponse<LaravelOrderReturn>> call, Response<ApiResponse<LaravelOrderReturn>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null) {
                    OrderReturn mapped = LaravelMapper.toOrderReturn(response.body().data);
                    refreshOrders(null);
                    refreshProducts(null);
                    callback.onSuccess(mapped);
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<LaravelOrderReturn>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    // --- Suppliers & Purchases ---
    public List<Supplier> getSuppliers() {
        return new ArrayList<>(suppliersCache);
    }

    public void refreshSuppliers(RepositoryCallback<List<Supplier>> callback) {
        if (useMock) {
            if (callback != null) callback.onSuccess(new ArrayList<>(suppliersCache));
            return;
        }
        apiService.getSuppliers().enqueue(new Callback<ApiResponse<List<LaravelSupplier>>>() {
            @Override
            public void onResponse(Call<ApiResponse<List<LaravelSupplier>>> call, Response<ApiResponse<List<LaravelSupplier>>> response) {
                if (response.isSuccessful() && response.body() != null) {
                    List<Supplier> mapped = LaravelMapper.toSuppliers(response.body().data);
                    suppliersCache.clear();
                    suppliersCache.addAll(mapped);
                    if (callback != null) callback.onSuccess(new ArrayList<>(suppliersCache));
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<List<LaravelSupplier>>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    public void addSupplier(Supplier s, RepositoryCallback<Supplier> callback) {
        if (s.getName() == null || s.getName().trim().isEmpty()) {
            Map<String, String> errors = new HashMap<>();
            errors.put("name", "Supplier name is required.");
            callback.onError("Validation Error", errors);
            return;
        }
        if (useMock) {
            if (s.getId() == null || s.getId().isEmpty()) {
                s.setId("sup_" + System.currentTimeMillis());
            }
            suppliersCache.add(s);
            callback.onSuccess(s);
            return;
        }

        Map<String, Object> body = new HashMap<>();
        body.put("name", s.getName().trim());
        if (s.getContactPerson() != null && !s.getContactPerson().trim().isEmpty()) body.put("contact_name", s.getContactPerson().trim());
        if (s.getPhone() != null && !s.getPhone().trim().isEmpty()) body.put("phone", s.getPhone().trim());
        if (s.getEmail() != null && !s.getEmail().trim().isEmpty()) body.put("email", s.getEmail().trim());

        apiService.createSupplier(body).enqueue(new Callback<ApiResponse<LaravelSupplier>>() {
            @Override
            public void onResponse(Call<ApiResponse<LaravelSupplier>> call, Response<ApiResponse<LaravelSupplier>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null) {
                    Supplier created = LaravelMapper.toSupplier(response.body().data);
                    suppliersCache.add(0, created);
                    callback.onSuccess(created);
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<LaravelSupplier>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    public void receivePurchase(Purchase purchase, RepositoryCallback<Purchase> callback) {
        if (purchase.getItems() == null || purchase.getItems().isEmpty()) {
            callback.onError("Purchase must contain at least one furniture item.", new HashMap<>());
            return;
        }

        if (useMock) {
            String nowStr = new SimpleDateFormat("yyyy-MM-dd HH:mm:ss", Locale.US).format(new Date());
            purchase.setPurchasedAt(nowStr);
            for (PurchaseItem item : purchase.getItems()) {
                for (Product p : productsCache) {
                    if (p.getId().equals(item.getProductId())) {
                        p.setStockQuantity(p.getStockQuantity() + item.getQuantityReceived());
                        stockMovementsCache.add(0, new StockMovement("sm_" + System.currentTimeMillis(), p.getId(), p.getName(), "PURCHASE", item.getQuantityReceived(), "PURCHASE-" + purchase.getId(), nowStr));
                        break;
                    }
                }
            }
            purchasesCache.add(0, purchase);
            callback.onSuccess(purchase);
            return;
        }

        Long supplierId = parseLongOrNull(purchase.getSupplierId());
        if (supplierId == null) {
            callback.onError("Invalid supplier selected.", new HashMap<>());
            return;
        }

        Map<String, Object> body = new HashMap<>();
        body.put("supplier_id", supplierId);
        if (purchase.getId() != null && !purchase.getId().isEmpty()) {
            body.put("reference", purchase.getId());
        }

        List<Map<String, Object>> itemsPayload = new ArrayList<>();
        for (PurchaseItem item : purchase.getItems()) {
            Long productId = parseLongOrNull(item.getProductId());
            if (productId == null) continue;
            Map<String, Object> itemMap = new HashMap<>();
            itemMap.put("product_id", productId);
            itemMap.put("quantity", item.getQuantityReceived());
            itemMap.put("unit_cost", item.getUnitCost());
            itemsPayload.add(itemMap);
        }
        body.put("items", itemsPayload);

        apiService.receivePurchase(body).enqueue(new Callback<ApiResponse<LaravelPurchase>>() {
            @Override
            public void onResponse(Call<ApiResponse<LaravelPurchase>> call, Response<ApiResponse<LaravelPurchase>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null) {
                    Purchase created = LaravelMapper.toPurchase(response.body().data);
                    purchasesCache.add(0, created);
                    refreshProducts(null);
                    refreshStockMovements(null);
                    callback.onSuccess(created);
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<LaravelPurchase>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    // --- Stock Movements Audit ---
    public List<StockMovement> getStockMovements() {
        return new ArrayList<>(stockMovementsCache);
    }

    public void refreshStockMovements(RepositoryCallback<List<StockMovement>> callback) {
        if (useMock) {
            if (callback != null) callback.onSuccess(new ArrayList<>(stockMovementsCache));
            return;
        }
        apiService.getStockMovements(50).enqueue(new Callback<ApiResponse<PaginatedData<LaravelStockMovement>>>() {
            @Override
            public void onResponse(Call<ApiResponse<PaginatedData<LaravelStockMovement>>> call, Response<ApiResponse<PaginatedData<LaravelStockMovement>>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null) {
                    List<StockMovement> mapped = LaravelMapper.toStockMovements(response.body().data.data);
                    stockMovementsCache.clear();
                    stockMovementsCache.addAll(mapped);
                    if (callback != null) callback.onSuccess(new ArrayList<>(stockMovementsCache));
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<PaginatedData<LaravelStockMovement>>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    // --- Sales Reports ---
    public void refreshSalesReport(String range, RepositoryCallback<SalesReport> callback) {
        if (useMock) {
            if (callback != null) callback.onSuccess(getSalesReport(range));
            return;
        }
        apiService.getDashboardSummary().enqueue(new Callback<ApiResponse<LaravelDashboardSummary>>() {
            @Override
            public void onResponse(Call<ApiResponse<LaravelDashboardSummary>> call, Response<ApiResponse<LaravelDashboardSummary>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null) {
                    LaravelDashboardSummary summary = response.body().data;
                    refreshOrders(new RepositoryCallback<List<Order>>() {
                        @Override
                        public void onSuccess(List<Order> result) {
                            SalesReport computed = getSalesReport(range);
                            if (summary.financials != null && summary.counts != null) {
                                SalesReport merged = new SalesReport(
                                        summary.financials.totalSales != null ? summary.financials.totalSales : computed.getTotalSales(),
                                        summary.financials.totalCollected != null ? summary.financials.totalCollected : computed.getCollectedPayments(),
                                        summary.financials.totalOutstanding != null ? summary.financials.totalOutstanding : computed.getOutstandingBalances(),
                                        computed.getTotalReturns(),
                                        summary.counts.orders,
                                        computed.getPaymentsByMethod(),
                                        computed.getTopProducts(),
                                        summary.counts.lowStockProducts
                                );
                                if (callback != null) callback.onSuccess(merged);
                            } else if (callback != null) {
                                callback.onSuccess(computed);
                            }
                        }

                        @Override
                        public void onError(String message, Map<String, String> fieldErrors) {
                            if (callback != null) callback.onSuccess(getSalesReport(range));
                        }
                    });
                } else {
                    handleRetrofitError(response, callback);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<LaravelDashboardSummary>> call, Throwable t) {
                handleNetworkFailure(t, callback);
            }
        });
    }

    public SalesReport getSalesReport(String range) {
        BigDecimal totalSales = BigDecimal.ZERO;
        BigDecimal collectedPayments = BigDecimal.ZERO;
        BigDecimal outstandingBalances = BigDecimal.ZERO;
        BigDecimal totalReturns = BigDecimal.ZERO;
        int orderCount = ordersCache.size();

        Map<String, BigDecimal> paymentsByMethod = new HashMap<>();
        paymentsByMethod.put("CASH", BigDecimal.ZERO);
        paymentsByMethod.put("CARD", BigDecimal.ZERO);
        paymentsByMethod.put("BANK_TRANSFER", BigDecimal.ZERO);

        Map<String, Integer> productQtySold = new HashMap<>();
        Map<String, String> productNameMap = new HashMap<>();
        Map<String, BigDecimal> productRevenueMap = new HashMap<>();

        for (Order o : ordersCache) {
            totalSales = totalSales.add(o.getTotal());
            collectedPayments = collectedPayments.add(o.getPaidAmount());
            outstandingBalances = outstandingBalances.add(o.getBalanceDue());

            for (OrderPayment p : o.getPayments()) {
                String method = p.getPaymentMethod() != null ? p.getPaymentMethod().toUpperCase(Locale.US) : "CASH";
                BigDecimal existing = paymentsByMethod.getOrDefault(method, BigDecimal.ZERO);
                paymentsByMethod.put(method, existing.add(p.getAmount()));
            }

            for (OrderReturn r : o.getReturns()) {
                totalReturns = totalReturns.add(r.getRefundAmount());
            }

            for (OrderItem item : o.getItems()) {
                String pid = item.getProductId();
                productQtySold.put(pid, productQtySold.getOrDefault(pid, 0) + item.getQuantity());
                productNameMap.put(pid, item.getProductName());
                productRevenueMap.put(pid, productRevenueMap.getOrDefault(pid, BigDecimal.ZERO).add(item.getSubtotal()));
            }
        }

        List<ProductSalesSummary> topProducts = new ArrayList<>();
        for (String pid : productQtySold.keySet()) {
            topProducts.add(new ProductSalesSummary(pid, productNameMap.get(pid), productQtySold.get(pid), productRevenueMap.get(pid)));
        }

        topProducts.sort((a, b) -> b.getTotalRevenue().compareTo(a.getTotalRevenue()));

        int lowStockCount = 0;
        for (Product p : productsCache) {
            if (p.isLowStock()) {
                lowStockCount++;
            }
        }

        return new SalesReport(totalSales, collectedPayments, outstandingBalances, totalReturns, orderCount, paymentsByMethod, topProducts, lowStockCount);
    }
}
