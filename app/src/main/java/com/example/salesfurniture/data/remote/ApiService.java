package com.example.salesfurniture.data.remote;

import com.example.salesfurniture.data.model.User;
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
import com.google.gson.annotations.SerializedName;

import java.util.List;
import java.util.Map;

import okhttp3.MultipartBody;
import okhttp3.RequestBody;
import retrofit2.Call;
import retrofit2.http.Body;
import retrofit2.http.DELETE;
import retrofit2.http.GET;
import retrofit2.http.Multipart;
import retrofit2.http.POST;
import retrofit2.http.PUT;
import retrofit2.http.Part;
import retrofit2.http.Path;
import retrofit2.http.Query;

public interface ApiService {

    // Auth
    @POST("login")
    Call<LoginResponse> login(@Body LoginRequest request);

    @POST("login/two-factor")
    Call<LoginResponse> verifyTwoFactor(@Body TwoFactorVerifyRequest request);

    @POST("login/two-factor/resend")
    Call<LoginResponse> resendTwoFactor(@Body TwoFactorResendRequest request);

    @POST("logout")
    Call<Void> logout();

    @GET("me")
    Call<ApiResponse<LaravelUser>> me();

    @Multipart
    @POST("me")
    Call<ApiResponse<LaravelUser>> updateProfile(
            @Part("name") RequestBody name,
            @Part("email") RequestBody email,
            @Part("remove_avatar") RequestBody removeAvatar,
            @Part MultipartBody.Part avatar
    );

    @PUT("me/password")
    Call<ApiResponse<Object>> updatePassword(@Body Map<String, Object> body);

    // Account / Staff Management (Admin CRUD)
    @GET("users")
    Call<ApiResponse<List<LaravelUser>>> getUsers();

    @POST("users")
    Call<ApiResponse<LaravelUser>> createUser(@Body Map<String, Object> body);

    @PUT("users/{id}")
    Call<ApiResponse<LaravelUser>> updateUser(@Path("id") String id, @Body Map<String, Object> body);

    @DELETE("users/{id}")
    Call<ApiResponse<Object>> deleteUser(@Path("id") String id);

    // Cashier Shifts
    @GET("cashier-shifts/current")
    Call<ApiResponse<LaravelCashierShift>> getCurrentShift();

    @POST("cashier-shifts/open")
    Call<ApiResponse<LaravelCashierShift>> openShift(@Body Map<String, Object> body);

    @POST("cashier-shifts/{shift}/close")
    Call<ApiResponse<LaravelCashierShift>> closeShift(@Path("shift") String shiftId, @Body Map<String, Object> body);

    // Categories
    @GET("categories")
    Call<ApiResponse<List<LaravelCategory>>> getCategories();

    @POST("categories")
    Call<ApiResponse<LaravelCategory>> createCategory(@Body Map<String, Object> body);

    // Products
    @GET("products")
    Call<ApiResponse<List<LaravelProduct>>> getProducts();

    @POST("products")
    Call<ApiResponse<LaravelProduct>> createProduct(@Body Map<String, Object> body);

    @PUT("products/{id}")
    Call<ApiResponse<LaravelProduct>> updateProduct(@Path("id") String id, @Body Map<String, Object> body);

    // Customers
    @GET("customers")
    Call<ApiResponse<PaginatedData<LaravelCustomer>>> getCustomers(@Query("per_page") int perPage);

    @POST("customers")
    Call<ApiResponse<LaravelCustomer>> createCustomer(@Body Map<String, Object> body);

    // Orders, Payments & Returns
    @GET("orders")
    Call<ApiResponse<PaginatedData<LaravelOrder>>> getOrders(@Query("per_page") int perPage);

    @POST("orders")
    Call<ApiResponse<LaravelOrder>> createOrder(@Body Map<String, Object> body);

    @POST("orders/{order}/payments")
    Call<ApiResponse<LaravelOrder>> recordPayment(@Path("order") String orderId, @Body Map<String, Object> body);

    @POST("orders/{order}/returns")
    Call<ApiResponse<LaravelOrderReturn>> processReturn(@Path("order") String orderId, @Body Map<String, Object> body);

    // Suppliers & Purchases
    @GET("suppliers")
    Call<ApiResponse<List<LaravelSupplier>>> getSuppliers();

    @POST("suppliers")
    Call<ApiResponse<LaravelSupplier>> createSupplier(@Body Map<String, Object> body);

    @POST("purchases")
    Call<ApiResponse<LaravelPurchase>> receivePurchase(@Body Map<String, Object> body);

    // Stock Movements
    @GET("stock-movements")
    Call<ApiResponse<PaginatedData<LaravelStockMovement>>> getStockMovements(@Query("per_page") int perPage);

    // Dashboard / Sales Summary
    @GET("dashboard/summary")
    Call<ApiResponse<LaravelDashboardSummary>> getDashboardSummary();

    class LoginRequest {
        public String email;
        public String password;
        @SerializedName("device_name")
        public String deviceName;

        public LoginRequest(String email, String password) {
            this.email = email;
            this.password = password;
            this.deviceName = "salesfurniture-android";
        }
    }

    class TwoFactorVerifyRequest {
        @SerializedName("challenge_token")
        public String challengeToken;
        public String code;

        public TwoFactorVerifyRequest(String challengeToken, String code) {
            this.challengeToken = challengeToken;
            this.code = code;
        }
    }

    class TwoFactorResendRequest {
        @SerializedName("challenge_token")
        public String challengeToken;

        public TwoFactorResendRequest(String challengeToken) {
            this.challengeToken = challengeToken;
        }
    }

    class LoginResponse {
        public boolean success;
        @SerializedName("requires_two_factor")
        public boolean requiresTwoFactor;
        @SerializedName("challenge_token")
        public String challengeToken;
        @SerializedName("masked_email")
        public String maskedEmail;
        @SerializedName("debug_code")
        public String debugCode;
        @SerializedName("has_totp")
        public boolean hasTotp;
        public String message;
        public String token;
        @SerializedName("token_type")
        public String tokenType;
        public User user;
    }
}
