package com.example.salesfurniture.data.remote;

import com.example.salesfurniture.data.local.SessionManager;

import java.io.IOException;

import okhttp3.Interceptor;
import okhttp3.Request;
import okhttp3.Response;

public class AuthInterceptor implements Interceptor {
    private final SessionManager sessionManager;
    private Runnable onSessionExpiredListener;

    public AuthInterceptor(SessionManager sessionManager) {
        this.sessionManager = sessionManager;
    }

    public void setOnSessionExpiredListener(Runnable listener) {
        this.onSessionExpiredListener = listener;
    }

    @Override
    public Response intercept(Chain chain) throws IOException {
        Request originalRequest = chain.request();
        Request.Builder builder = originalRequest.newBuilder()
                .header("Accept", "application/json");

        String token = sessionManager.getToken();
        if (token != null && !token.isEmpty()) {
            builder.header("Authorization", "Bearer " + token);
        }

        Response response = chain.proceed(builder.build());

        if (response.code() == 401) {
            sessionManager.clearSession();
            if (onSessionExpiredListener != null) {
                onSessionExpiredListener.run();
            }
        }

        return response;
    }
}
