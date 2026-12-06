package com.example.salesfurniture.data.remote;

import com.google.gson.JsonElement;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;

import java.util.HashMap;
import java.util.Map;

public class LaravelErrorParser {

    public static class ErrorResult {
        private final String message;
        private final Map<String, String> fieldErrors;

        public ErrorResult(String message, Map<String, String> fieldErrors) {
            this.message = message;
            this.fieldErrors = fieldErrors != null ? fieldErrors : new HashMap<>();
        }

        public String getMessage() { return message; }
        public Map<String, String> getFieldErrors() { return fieldErrors; }
        public String getFieldError(String field) { return fieldErrors.get(field); }
    }

    public static ErrorResult parseErrorResponse(String responseJson) {
        if (responseJson == null || responseJson.trim().isEmpty()) {
            return new ErrorResult("An unexpected error occurred.", new HashMap<>());
        }
        try {
            JsonObject jsonObject = JsonParser.parseString(responseJson).getAsJsonObject();
            String message = jsonObject.has("message") ? jsonObject.get("message").getAsString() : "Validation failed";
            Map<String, String> fieldErrors = new HashMap<>();

            if (jsonObject.has("errors") && jsonObject.get("errors").isJsonObject()) {
                JsonObject errorsObj = jsonObject.getAsJsonObject("errors");
                for (Map.Entry<String, JsonElement> entry : errorsObj.entrySet()) {
                    String field = entry.getKey();
                    if (entry.getValue().isJsonArray() && entry.getValue().getAsJsonArray().size() > 0) {
                        String firstError = entry.getValue().getAsJsonArray().get(0).getAsString();
                        fieldErrors.put(field, firstError);
                    } else if (entry.getValue().isJsonPrimitive()) {
                        fieldErrors.put(field, entry.getValue().getAsString());
                    }
                }
            }
            return new ErrorResult(message, fieldErrors);
        } catch (Exception e) {
            return new ErrorResult("Failed to parse response: " + e.getMessage(), new HashMap<>());
        }
    }
}
