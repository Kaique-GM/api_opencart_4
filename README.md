# API OpenCart 4.x

API desenvolvida para integração direta com o **OpenCart 4.x**, permitindo o envio, atualização e consulta de dados sem depender de APIs externas do próprio OpenCart.

## 📌 Sobre o projeto

Esta API foi criada para facilitar a comunicação entre um sistema externo (ERP, por exemplo) e o banco de dados do OpenCart.

Ela atua **diretamente no banco de dados**, sem consumir endpoints nativos do OpenCart, garantindo mais controle e performance na integração.

## ⚠️ Compatibilidade

> ✅ **Compatível exclusivamente com OpenCart 4.x**

Pode não funcionar corretamente em versões anteriores do OpenCart devido a diferenças na estrutura do banco.

## 🚀 Funcionalidades

- 📦 **Criação de produtos**
- 🔄 **Atualização de produtos**
- 📥 **Consulta de pedidos**
- 📄 **Envio de documentos para pedidos**
  - XML (NF-e)
  - DANFE / outros arquivos relacionados

## 🧠 Como funciona

- A API recebe os dados (produtos, pedidos, documentos)
- Processa e salva diretamente nas tabelas do OpenCart
- Ideal para integrações com ERP

## 📁 Estrutura geral

- Integração direta com tabelas do OpenCart
- Manipulação de produtos (`oc_product`, etc.)
- Leitura de pedidos (`oc_order`, etc.)
- Upload e associação de arquivos aos pedidos