<!DOCTYPE html>
<html>
<head>
    <title>Test Users AJAX</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .result { margin: 20px 0; padding: 10px; border: 1px solid #ccc; }
        .success { background-color: #d4edda; border-color: #c3e6cb; }
        .error { background-color: #f8d7da; border-color: #f5c6cb; }
        pre { background-color: #f8f9fa; padding: 10px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>Test Users AJAX Endpoint</h1>
    
    <button onclick="testUsersAjax()">Test Users AJAX</button>
    <button onclick="testDirectPHP()">Test Direct PHP</button>
    
    <div id="result"></div>
    
    <script>
        function testUsersAjax() {
            const resultDiv = document.getElementById('result');
            resultDiv.innerHTML = '<div class="result">Testing AJAX endpoint...</div>';
            
            fetch('get_users_ajax.php')
                .then(response => {
                    console.log('Response status:', response.status);
                    console.log('Response headers:', response.headers);
                    return response.text();
                })
                .then(text => {
                    console.log('Raw response:', text);
                    try {
                        const data = JSON.parse(text);
                        if (data.success) {
                            resultDiv.innerHTML = `
                                <div class="result success">
                                    <h3>✅ Success!</h3>
                                    <p>Total users: ${data.total}</p>
                                    <h4>Users:</h4>
                                    <pre>${JSON.stringify(data.users, null, 2)}</pre>
                                    <h4>Debug Info:</h4>
                                    <pre>${JSON.stringify(data.debug, null, 2)}</pre>
                                </div>
                            `;
                        } else {
                            resultDiv.innerHTML = `
                                <div class="result error">
                                    <h3>❌ Error!</h3>
                                    <p>Message: ${data.message}</p>
                                    <h4>Debug Info:</h4>
                                    <pre>${JSON.stringify(data.debug, null, 2)}</pre>
                                </div>
                            `;
                        }
                    } catch (e) {
                        resultDiv.innerHTML = `
                            <div class="result error">
                                <h3>❌ JSON Parse Error!</h3>
                                <p>Error: ${e.message}</p>
                                <h4>Raw Response:</h4>
                                <pre>${text}</pre>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    resultDiv.innerHTML = `
                        <div class="result error">
                            <h3>❌ Fetch Error!</h3>
                            <p>Error: ${error.message}</p>
                        </div>
                    `;
                });
        }
        
        function testDirectPHP() {
            const resultDiv = document.getElementById('result');
            resultDiv.innerHTML = '<div class="result">Testing direct PHP...</div>';
            
            fetch('test_db.php')
                .then(response => response.text())
                .then(html => {
                    resultDiv.innerHTML = `
                        <div class="result">
                            <h3>Direct PHP Test Result:</h3>
                            <div style="border: 1px solid #ccc; padding: 10px; background: white;">
                                ${html}
                            </div>
                        </div>
                    `;
                })
                .catch(error => {
                    resultDiv.innerHTML = `
                        <div class="result error">
                            <h3>❌ Direct PHP Error!</h3>
                            <p>Error: ${error.message}</p>
                        </div>
                    `;
                });
        }
    </script>
</body>
</html>
